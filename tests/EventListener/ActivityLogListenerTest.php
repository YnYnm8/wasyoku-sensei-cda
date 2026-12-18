<?php

namespace App\Tests\EventListener;

use App\Entity\Recipe;
use App\Entity\User;
use App\Event\FavoriteCreatedEvent;
use App\EventListener\ActivityLogListener;
use App\Service\ActivityLogService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ActivityLogListenerTest extends TestCase
{
    // Unit test 1: the listener records the favorite in the activity log
    public function testListenerLogsFavoriteCreated(): void
    {
        // ① Arrange(準備)
        // Stub：番号を聞かれたら、決まった番号を答える（保存していないので、本物には番号がない）
        $user = $this->createStub(User::class);
        $user->method('getId')->willReturn(7);
        $recipe = $this->createStub(Recipe::class);
        $recipe->method('getId')->willReturn(12);

        // 封筒：ユーザー7が、レシピ12を、3人分でお気に入りにした
        $event = new FavoriteCreatedEvent($user, $recipe, 3);

        // Mock：log() が1回、この内容で呼ばれることを確かめる
        $activityLogService = $this->createMock(ActivityLogService::class);
        $activityLogService->expects($this->once())
            ->method('log')
            ->with('favorite_created', 7, ['recipeId' => 12, 'personCount' => 3]);

        // Stub：ログの係（今回は確かめない）
        $logger = $this->createStub(LoggerInterface::class);

        $listener = new ActivityLogListener($activityLogService, $logger);

        // ② Act(実行)：封筒を受け取る
        $listener->onFavoriteCreated($event);

        // ③ Assert(検証)：Mock の expects が確かめてくれる
    }

    // Unit test 2: if logging fails, the listener does not stop the favorite and writes an error
    public function testListenerWritesErrorWhenLoggingFails(): void
    {
        // ① Arrange(準備)
        $user = $this->createStub(User::class);
        $user->method('getId')->willReturn(7);
        $recipe = $this->createStub(Recipe::class);
        $recipe->method('getId')->willReturn(12);
        $event = new FavoriteCreatedEvent($user, $recipe, 3);

        // Stub：記録係は、log() を呼ばれたら失敗する（MongoDB が止まっている、というふり）
        $activityLogService = $this->createStub(ActivityLogService::class);
        $activityLogService->method('log')
            ->willThrowException(new \RuntimeException('MongoDB indisponible'));

        // Mock：エラーが「1回」書きとめられることを確かめる
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error');

        $listener = new ActivityLogListener($activityLogService, $logger);

        // ② Act(実行)：例外が外に出たら、ここでテストが止まる
        $listener->onFavoriteCreated($event);

        // ③ Assert(検証)：Mock の expects が確かめてくれる
        //   最後まで進めば「例外が外に出なかった＝お気に入りの登録は止まらない」ことも確かめられている
    }
}