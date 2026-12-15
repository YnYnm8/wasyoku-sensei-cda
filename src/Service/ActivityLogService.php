<?php

namespace App\Service;

use App\Document\ActivityLog;
use Doctrine\ODM\MongoDB\DocumentManager;

class ActivityLogService
{
    public function __construct(
        private readonly DocumentManager $documentManager,   // ① 書く係（MongoDB 用）
    ) {}

    public function log(string $type, int $userId, array $details = []): ActivityLog
    {
        $activityLog = new ActivityLog();                 // ② 新しい記録を作る

        $activityLog->setType($type);               // ③ 4つの setter で中身を入れる
        $activityLog->setUserId($userId);
        $activityLog->setOccurredAt(new \DateTimeImmutable());
        $activityLog->setDetails($details);

        $this->documentManager->persist($activityLog);  // ④ 保存の準備
        $this->documentManager->flush();               // ⑤ 実際に保存する

        return $activityLog;
    }
      public function findRecentRecipeViews(int $userId, int $limit = 20): array
    {
        return $this->documentManager
            ->getRepository(ActivityLog::class)
            ->findBy(
                ['type' => 'recipe_viewed', 'userId' => $userId],   // 見た記録で、この人のもの
                ['occurredAt' => 'DESC'],                           // 新しい順
                $limit                                              // 20件まで
            );
    }
}