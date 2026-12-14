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
}