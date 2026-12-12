<?php

namespace App\Tests\Service;

use App\Document\ActivityLog;
use App\Service\ActivityLogService;
use Doctrine\ODM\MongoDB\DocumentManager;
use PHPUnit\Framework\TestCase;

class ActivityLogServiceTest extends TestCase
{
    public function testLogSavesActivityWithAllInformation(): void
    {
        // Arrange（準備）：DocumentManager の偽物を作り、何が呼ばれるはずかを決める
        $documentManager = $this->createMock(DocumentManager::class);       // ①
        $documentManager->expects($this->once())                  // ② 1回呼ばれるはず
            ->method('persist')
            ->with($this->isInstanceOf(ActivityLog::class));
        $documentManager->expects($this->once())                  // ③ 1回呼ばれるはず
            ->method('flush');                                     // ④ 保存を実行するメソッド

        $service = new ActivityLogService($documentManager);

        // Act（実行）
        $activityLog = $service->log('recipe_viewed', 3, ['recipeId' => 5]);

        // Assert（検証）：返ってきた記録に、正しい中身が入っているか
        $this->assertSame('recipe_viewed', $activityLog->gettype());  // ⑤
        $this->assertSame(3, $activityLog->getUserId());
        $this->assertSame(['recipeId' => 5], $activityLog->getDetails()); // ⑥
        $this->assertInstanceOf(\DateTimeInterface::class, $activityLog->getOccurredAt());
    }

    public function testLogUsesEmptyDetailsByDefault(): void
    {
        // Arrange
        $documentManager = $this->createStub(DocumentManager::class);
        $service = new ActivityLogService($documentManager);

        // Act：details を渡さずに呼ぶ
        $activityLog = $service->log('user_logged_in', 3);

        // Assert：details は空の配列のはず
        $this->assertSame([], $activityLog->getDetails());     // ⑦
    }
}