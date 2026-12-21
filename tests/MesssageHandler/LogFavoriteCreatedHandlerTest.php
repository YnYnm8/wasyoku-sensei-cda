<?php

namespace App\Tests\MessageHandler;

use App\Message\LogFavoriteCreated;
use App\MessageHandler\LogFavoriteCreatedHandler;
use App\Service\ActivityLogService;
use PHPUnit\Framework\TestCase;

class LogFavoriteCreatedHandlerTest extends TestCase
{
    // Unit test 1: the handler asks the activity log service to record the favorite
    public function testHandlerLogsFavoriteCreated(): void
    {
        // 1 Arrange(準備)：注文票は番号だけなので、Stub はいらない
        $message = new LogFavoriteCreated(7, 12, 3);

        // Mock：記録係の log() が1回、この内容で呼ばれるか
        $activityLogService = $this->createMock(ActivityLogService::class);
        $activityLogService->expects($this->once())
            ->method('log')                                                  // ← 空欄1
            ->with('favorite_created', 7, ['recipeId' => 12, 'personCount' => 3]);   // ← 空欄2：記録の種類

        $handler = new LogFavoriteCreatedHandler($activityLogService);

        // 2 Act(実行)：__invoke があるので、関数のように呼べる
        $handler($message);
    }

    // Unit test 2: if logging fails, the exception goes out so Messenger can retry
    public function testHandlerLetsExceptionGoOutWhenLoggingFails(): void
    {
        // 1 Arrange(準備)
        $message = new LogFavoriteCreated(7, 12, 3);

        // Stub：記録係は、log() を呼ばれたら失敗する(MongoDB が止まっている、というふり)
        $activityLogService = $this->createStub(ActivityLogService::class);
        $activityLogService->method('log')
            ->willThrowException(new \RuntimeException('MongoDB indisponible'));

        $handler = new LogFavoriteCreatedHandler($activityLogService);

        // 3 Assert(検証)を先に書く：「この例外が外に出てくるはず」
        $this->expectException(\RuntimeException::class);                        // ← 空欄3

        // 2 Act(実行)
        $handler($message);
    }
}