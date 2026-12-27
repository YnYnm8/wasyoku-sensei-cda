<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\Favorite;
use App\Entity\Recipe;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use App\Document\ActivityLog;
use Doctrine\ODM\MongoDB\DocumentManager;
use App\Tests\Double\SpyHub;
use Symfony\Component\Mercure\HubInterface;

class FavoriteControllerTest extends WebTestCase
{
    // Case 6: a visitor who is not logged in cannot see the favorites page
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        // Arrange(準備): ブラウザの代わりになるクライアントを作る（ログインしていない状態）
        $client = static::createClient();

        // Act(実行): ログインせずに、お気に入りのページを開く
        $client->request('GET', '/favorite');

        // Assert(検証): ログインページに移動するはず
        $this->assertResponseRedirects('/login');
    }
    // Case 1: a logged-in user adds a recipe to favorites for 1 person
    public function testUserCanAddRecipeToFavoritesForOnePerson(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // fixtures のユーザー（john）と、最初のレシピを使う
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        // 前回のテストで登録したお気に入りが残っていたら、消してから始める
        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            $entityManager->remove($existing);
            $entityManager->flush();
        }

        // john でログインした状態にする
        $client->loginUser($user);

        // ② Act(実行): レシピのページを開いて、「Ajouter aux favoris」を押す
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('Ajouter aux favoris')->form();
        $client->submit($form);

        // ③ Assert(検証)
        // レシピの一覧に移動するはず
        $this->assertResponseRedirects('/recipe');

        // データベースに、人数 1 で保存されているはず
        $favorite = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        $this->assertNotNull($favorite);
        $this->assertSame(1, $favorite->getPerson());
    }
    // Case 2: a logged-in user adds a recipe to favorites for 3 people
    public function testUserCanAddRecipeToFavoritesForThreePeople(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            $entityManager->remove($existing);
            $entityManager->flush();
        }

        $client->loginUser($user);

        // ② Act(実行)
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('Ajouter aux favoris')->form();
        $form['person_count'] = 3;   // ★1 ＋ボタンを2回押した代わりに、人数の欄に 3 を入れる
        $client->submit($form);

        // ③ Assert(検証)
        $this->assertResponseRedirects('/recipe');

        $favorite = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        $this->assertNotNull($favorite);
        $this->assertSame(3, $favorite->getPerson());   // ★2 期待する人数を 3 にする
    }

    // Case 3: a logged-in user removes a recipe from favorites
    public function testUserCanRemoveRecipeFromFavorites(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        // まだお気に入りでなければ、作っておく（「お気に入りに入っている」状態から始める）
        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if (!$existing) {
            $favorite = new Favorite();
            $favorite->setUser($user);
            $favorite->setRecipe($recipe);
            $favorite->setPerson(1);
            $entityManager->persist($favorite);
            $entityManager->flush();
        }

        $client->loginUser($user);

        // ② Act(実行): レシピのページを開いて、♥ ボタンを押す（アプリに消してもらう）
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('♥')->form();
        $client->submit($form);


        // ③ Assert(検証)
        $this->assertResponseRedirects('/recipe');

        // データベースから、お気に入りがなくなっているはず
        $favorite = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        $this->assertNull($favorite);
    }
    public function testAddingSameRecipeTwiceDoesNotCreateDuplicate(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // fixtures のユーザー（john）と、最初のレシピを使う
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        // 前回のテストで登録したお気に入りが残っていたら、消してから始める
        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            $entityManager->remove($existing);
            $entityManager->flush();
        }

        // john でログインした状態にする
        $client->loginUser($user);

        // ② Act(実行): 同じフォームを2回送る（古いタブで、もう一度ボタンを押したのと同じ）
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('Ajouter aux favoris')->form();
        $client->submit($form);
        $client->submit($form);

        // ③ Assert(検証)
        // 2回目のあとも、レシピの一覧に移動するはず
        $this->assertResponseRedirects('/recipe');

        // お気に入りは1件だけのはず（2件に増えていない）
        $count = $entityManager->getRepository(Favorite::class)->count(['user' => $user, 'recipe' => $recipe]);
        $this->assertSame(1, $count);

        // ③ Assert(検証)
        // 2回目のあとも、レシピの一覧に移動するはず
        $this->assertResponseRedirects('/recipe');

        // お気に入りは1件だけのはず（2件に増えていない）
        $count = $entityManager->getRepository(Favorite::class)->count(['user' => $user, 'recipe' => $recipe]);
        $this->assertSame(1, $count);
    }
    public function testInvalidCsrfTokenDoesNotAddFavorite(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            $entityManager->remove($existing);
            $entityManager->flush();
        }

        $client->loginUser($user);

        // ② Act(実行)
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('Ajouter aux favoris')->form();
        $form['_token'] = 'invalid-token';   // 正しくない CSRF トークンに書き換える（外部からの不正なリクエストのかわり）       
        $client->submit($form);
        // ③ Assert(検証)
        $this->assertResponseRedirects('/recipe');

        $favorite = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        $this->assertNull($favorite);
    }
    // Case 7: a number of people outside 1 to 10 is refused, with a message
    public function testInvalidPersonCountIsRefusedWithMessage(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            $entityManager->remove($existing);
            $entityManager->flush();
        }

        $client->loginUser($user);

        // ② Act(実行)：人数の欄を 11 に書き換えて送る
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('Ajouter aux favoris')->form();
        $form['person_count'] = 11;
        $client->submit($form);

        // ③ Assert(検証)
        // レシピのページに戻るはず
        $this->assertResponseRedirects('/recipe/' . $recipe->getId());

        // 移動先のページを開くと、エラーメッセージが出ているはず
        $client->followRedirect();
        $this->assertSelectorTextContains('[role="alert"]', 'entre 1 et 10');

        // お気に入りは保存されていないはず
        $favorite = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        $this->assertNull($favorite);
    }
    // Case 7 (13.3): adding a favorite creates a favorite_created log in MongoDB
    public function testAddingFavoriteCreatesActivityLog(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $documentManager = static::getContainer()->get(DocumentManager::class);

        // MongoDB の記録を空にする（前のテストの記録が残らないように）
        $documentManager->getDocumentCollection(ActivityLog::class)->deleteMany([]);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        // 前のテストのお気に入りが残っていたら消す
        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            $entityManager->remove($existing);
            $entityManager->flush();
        }

        $client->loginUser($user);

        // ② Act(実行)：3人分でお気に入りに追加する（Case 2 と同じ）
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('Ajouter aux favoris')->form();
        $form['person_count'] = 3;
        $client->submit($form);

        // ③ Assert(検証)
        $this->assertResponseRedirects('/recipe');

        // MongoDB に、このユーザーの記録が1件あるはず
        $logs = $documentManager->getRepository(ActivityLog::class)->findBy([
            'type'   => 'favorite_created',
            'userId' => $user->getId(),
        ]);
        $this->assertCount(1, $logs);
        $this->assertSame(
            ['recipeId' => $recipe->getId(), 'personCount' => 3],
            $logs[0]->getDetails()
        );
    }
    // Case 8 (14.1): the recipe page shows the number of favorites
    public function testRecipePageShowsFavoriteCount(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        // 期待する数：MySQL で数えた、このレシピのお気に入りの数
        $expected = $entityManager->getRepository(Favorite::class)->count(['recipe' => $recipe]);   // ← 空欄1

        // ② Act(実行)：レシピのページを開く（ログインしなくても見られる）
        $client->request('GET', '/recipe/' . $recipe->getId());

        // ③ Assert(検証)：id="favorite-count" の中に、その数が出ているはず
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('#favorite-count', (string) $expected);
    }

    // Case 9 (14.5): adding a favorite publishes the new count on Mercure
    public function testAddingFavoritePublishesFavoriteCount(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $recipe = $entityManager->getRepository(Recipe::class)->findOneBy([]);

        // 前のテストのお気に入りが残っていたら消す
        $existing = $entityManager->getRepository(Favorite::class)->findOneBy(['user' => $user, 'recipe' => $recipe]);
        if ($existing) {
            $entityManager->remove($existing);
            $entityManager->flush();
        }

        $client->loginUser($user);

        SpyHub::$published = [];   // ← 足す：前のテストの封筒を消しておく

        // ② Act(実行)：お気に入りに追加する
        $crawler = $client->request('GET', '/recipe/' . $recipe->getId());
        $form = $crawler->selectButton('Ajouter aux favoris')->form();
        $client->submit($form);

        // ③ Assert(検証)
        $this->assertResponseRedirects('/recipe');

        // 期待する数：MySQL で数えた、このレシピのお気に入りの数
        $expected = $entityManager->getRepository(Favorite::class)->count(['recipe' => $recipe]);

        // Spy のメモ帳（壁）を見る
        $this->assertCount(1, SpyHub::$published);
        $update = SpyHub::$published[0];
        $this->assertSame(['/recipes/' . $recipe->getId() . '/favorites'], $update->getTopics());
        $this->assertSame(json_encode(['count' => $expected]), $update->getData());    
    }
}
