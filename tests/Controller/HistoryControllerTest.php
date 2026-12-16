<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HistoryControllerTest extends WebTestCase
{
    // ログインしていない → ログインページへ移動
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        // Arrange(準備): ログインしていないお客さん
        $client = static::createClient();

        // Act(実行): 履歴のページを開く
        $client->request('GET', '/history');

        // Assert(検証): ログインページに移動するはず
        $this->assertResponseRedirects('/login');
    }

    // ログインしている → ページが表示される
    public function testLoggedInUserSeesHistoryPage(): void
    {
        // ① Arrange(準備)
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'john@example.com']);
        $client->loginUser($user);

        // ② Act(実行): 履歴のページ（API ではない）を開く
        $client->request('GET', '/history');

        // ③ Assert(検証)
        $this->assertResponseIsSuccessful();                              // ページが表示された（200）
        $this->assertSelectorTextContains('h2', 'Récemment consultées');  // 見出しにこの文字がある
        $this->assertSelectorExists('#history-list');                     // 一覧を入れる場所がある
    }
}