<?php

namespace App\Tests\Controller;

use App\Document\ActivityLog;
use App\Entity\Recipe;
use App\Entity\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ViewHistoryControllerTest extends WebTestCase
{
    // テストで何度も使う「JSON で POST を送る」を、1つのメソッドにまとめる
    private function postJson(KernelBrowser $client, array $data): void
    {
        $client->request(
            'POST',
            '/api/history',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($data)
        );
    }

    // ① ログインしていない → 401
    public function testAnonymousUserGetsUnauthorized(): void
    {
        // Arrange
        $client = static::createClient();

        // Act
        $this->postJson($client, ['recipeId' => 1]);

        // Assert
        $this->assertResponseStatusCodeSame(401);
    }

    // ② ログインして、正しいレシピ → 201 と、MongoDB に記録が1つ
    public function testLoggedInUserCanRecordView(): void
    {
        // Arrange
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $documentManager = static::getContainer()->get(DocumentManager::class);

        // テストの前に、MongoDB の記録を空にする（前のテストの記録が残らないように）
        $documentManager->getDocumentCollection(ActivityLog::class)->deleteMany([]);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);
        $client->loginUser($user);

        // Act
        $this->postJson($client, ['recipeId' => $recipe->getId()]);

        // Assert：201 が返る
        $this->assertResponseStatusCodeSame(201);

        // Assert：MongoDB に、このユーザーの recipe_viewed の記録が1つある
        $logs = $documentManager->getRepository(ActivityLog::class)->findBy([
            'type' => 'recipe_viewed',
            'userId' => $user->getId(),
        ]);
        $this->assertCount(1, $logs);
        $this->assertSame(['recipeId' => $recipe->getId()], $logs[0]->getDetails());
    }

    // ③ recipeId を送らない → 400
    public function testMissingRecipeIdReturnsBadRequest(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $client->loginUser($user);

        $this->postJson($client, []);                           // 空のデータを送る

        $this->assertResponseStatusCodeSame(400);
    }

    // ④ 存在しないレシピ → 400
    public function testUnknownRecipeReturnsBadRequest(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $client->loginUser($user);

        $this->postJson($client, ['recipeId' => 999999]);      // ありえないレシピの番号を送る

        $this->assertResponseStatusCodeSame(400);
    }

    public function testAnonymousUserCannotReadHistory(): void
    {
        // Arrange
        $client = static::createClient();

        // Act
        $client->request('GET', '/api/history');

        // Assert
        $this->assertResponseStatusCodeSame(401);
    }
    public function testUserWithoutHistoryGetsEmptyList(): void
    {
        // Arrange
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $documentManager = static::getContainer()->get(DocumentManager::class);   // 1. MongoDB の係

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $client->loginUser($user);

        // john の記録が残っていれば、全部消す（0個なら何もしない）
        $logs = $documentManager->getRepository(ActivityLog::class)->findBy(['userId' => $user->getId()]);  // 1. 2.
        foreach ($logs as $log) {                                                 // 3.
            $documentManager->remove($log);                                       // 4.
        }
        $documentManager->flush();

        // Act
        $client->request('GET', '/api/history');                                  // 5.

        // Assert
        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame([], $data);                                             // 6.
    }

    public function testRecentViewsComeFirst(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $documentManager = static::getContainer()->get(DocumentManager::class);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $client->loginUser($user);
        $logs = $documentManager->getRepository(ActivityLog::class)->findBy(['userId' => $user->getId()]);  // 1. 2.
        foreach ($logs as $log) {                                                 // 3.
            $documentManager->remove($log);                                       // 4.
        }
        $documentManager->flush();

        $recipes = $entityManager->getRepository(Recipe::class)->findBy([], null, 3);
        $old = new ActivityLog();
        $old->setType('recipe_viewed');
        $old->setUserId($user->getId());
        $old->setDetails(['recipeId' => $recipes[0]->getId()]);
        $old->setOccurredAt(new \DateTimeImmutable('-2 hours'));   // 2時間前
        $documentManager->persist($old);

        $middle = new ActivityLog();
        $middle->setType('recipe_viewed');
        $middle->setUserId($user->getId());
        $middle->setDetails(['recipeId' => $recipes[1]->getId()]);
        $middle->setOccurredAt(new \DateTimeImmutable('-1 hours'));   // １時間前
        $documentManager->persist($middle);

        $last = new ActivityLog();
        $last->setType('recipe_viewed');
        $last->setUserId($user->getId());
        $last->setDetails(['recipeId' => $recipes[2]->getId()]);
        $last->setOccurredAt(new \DateTimeImmutable('now'));
        $documentManager->persist($last);
        $documentManager->flush();

        // ② Act(実行)
        $client->request('GET', '/api/history');

        // ③ Assert(検証)
        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(3, $data);
        $this->assertSame($recipes[2]->getId(), $data[0]['recipeId']);
        $this->assertSame($recipes[0]->getId(), $data[2]['recipeId']);
    }

    // Case 【番号】: 【何を確かめるか（英語）】
    public function testUserSeesOnlyOwnHistory(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $documentManager = static::getContainer()->get(DocumentManager::class);

        // 人を2人探す（使う前に）
        $john = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $luz = $entityManager->getRepository(User::class)->findOneBy(['email' => 'luz@example.com']);

        // john の記録を全部消す
        $logs = $documentManager->getRepository(ActivityLog::class)->findBy(['userId' => $john->getId()]);
        foreach ($logs as $log) {
            $documentManager->remove($log);
        }
        $documentManager->flush();

        // レシピを2つ取り出す（MySQL の係）
        $recipes = $entityManager->getRepository(Recipe::class)->findBy([], null, 2);

        // john の記録
        $johnLog = new ActivityLog();
        $johnLog->setType('recipe_viewed');
        $johnLog->setUserId($john->getId());
        $johnLog->setDetails(['recipeId' => $recipes[0]->getId()]);
        $johnLog->setOccurredAt(new \DateTimeImmutable('now'));
        $documentManager->persist($johnLog);

        // luz の記録（john とちがうレシピ）
        $luzLog = new ActivityLog();
        $luzLog->setType('recipe_viewed');
        $luzLog->setUserId($luz->getId());
        $luzLog->setDetails(['recipeId' => $recipes[1]->getId()]);
        $luzLog->setOccurredAt(new \DateTimeImmutable('now'));
        $documentManager->persist($luzLog);
        $documentManager->flush();

        // john でログイン
        $client->loginUser($john);


        // ② Act(実行)
        $client->request('GET', '/api/history');


        // ③ Assert(検証)
        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $data);
        $this->assertSame($recipes[0]->getId(), $data[0]['recipeId']);
    }


    // Case 【番号】: 【何を確かめるか（英語）】
        public function testHistoryIsLimitedToTwentyItems(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $documentManager = static::getContainer()->get(DocumentManager::class);

        $john = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);

        // john の記録を全部消す
        $logs = $documentManager->getRepository(ActivityLog::class)->findBy(['userId' => $john->getId()]);
        foreach ($logs as $log) {
            $documentManager->remove($log);
        }
        $documentManager->flush();

        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        // john の記録を25個作る（1分前、2分前、…、25分前）
        for ($i = 1; $i <= 25; $i++) {
            $log = new ActivityLog();
            $log->setType('recipe_viewed');
            $log->setUserId($john->getId());
            $log->setDetails(['recipeId' => $recipe->getId()]);
            $log->setOccurredAt(new \DateTimeImmutable("-$i minutes"));
            $documentManager->persist($log);      // 25回
        }
        $documentManager->flush();                // 最後に1回

        $client->loginUser($john);

        // ② Act(実行)
        $client->request('GET', '/api/history');

        // ③ Assert(検証)
        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
}
}