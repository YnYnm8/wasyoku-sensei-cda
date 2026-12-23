<?php

namespace App\Tests\EventListener;

use App\Entity\Recipe;
use App\Entity\User;
use App\Event\FavoriteCreatedEvent;
use App\EventListener\FavoriteCounterListener;
use App\Repository\FavoriteRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

class FavoriteCounterListenerTest extends TestCase
{
    // Unit test 1: the listener publishes the total number of favorites on the recipe topic
    public function testListenerPublishesFavoriteCount(): void
    {
        // 1 Arrange(準備)
        $user = $this->createStub(User::class);
        $recipe = $this->createStub(Recipe::class);
        $recipe->method('getId')->willReturn(12);
        $event = new FavoriteCreatedEvent($user, $recipe, 1);

        // Stub：数える係は「5」と答える
        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('count')->willReturn(5);              // ← 空欄1

        // Mock：ハブ。publish() が1回呼ばれて、中身が正しいか調べる
        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())
            ->method('publish')
            ->with($this->callback(function (Update $update): bool {
                $this->assertSame(['/recipes/12/favorites'], $update->getTopics());
                $this->assertSame('{"count":5}', $update->getData());      // ← 空欄2
                return true;
            }))
            ->willReturn('id');   // publish() は「お知らせの番号」を返す約束なので、何か返させる

        $logger = $this->createStub(LoggerInterface::class);
        $listener = new FavoriteCounterListener($hub, $favoriteRepository, $logger);

        // 2 Act(実行)
        $listener->onFavoriteCreated($event);
    }
        // Unit test 2: if the hub fails, the exception does not go out and an error is logged
    public function testListenerLogsErrorWhenHubFails(): void
    {
        // 1 Arrange(準備)
        $user = $this->createStub(User::class);
        $recipe = $this->createStub(Recipe::class);
        $recipe->method('getId')->willReturn(12);
        $event = new FavoriteCreatedEvent($user, $recipe, 1);

        $favoriteRepository = $this->createStub(FavoriteRepository::class);
        $favoriteRepository->method('count')->willReturn(5);

        // Stub：ハブは、publish() を呼ばれたら失敗する（ハブが止まっている、というふり）
        $hub = $this->createStub(HubInterface::class);
        $hub->method('publish')                                               // ← 空欄1
            ->willThrowException(new \RuntimeException('Hub Mercure indisponible'));

        // Mock：エラーが1回書きとめられることを確かめる
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())                                   // ← 空欄2：何回？
            ->method('error');                                              // ← 空欄3：Listener の catch の中を見る

        $listener = new FavoriteCounterListener($hub, $favoriteRepository, $logger);

        // 2 Act(実行)：例外が外に出たら、ここでテストが止まる
        $listener->onFavoriteCreated($event);

        // 3 Assert(検証)：最後まで進めば「例外が外に出なかった＝お気に入りの登録は止まらない」
    }
}