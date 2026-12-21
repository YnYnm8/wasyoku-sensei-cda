<?php

namespace App\MessageHandler;

use App\Message\LogFavoriteCreated;
use App\Service\ActivityLogService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

// この印で、Symfony が「LogFavoriteCreated の注文票は、この係に渡す」と覚えてくれる
#[AsMessageHandler]
final class LogFavoriteCreatedHandler
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
    ) {}

    // 注文票を1枚受け取ったときに呼ばれる
    public function __invoke(LogFavoriteCreated $message): void
    {
        $this->activityLogService->log(
            'favorite_created',                              
            $message->userId,                      
            [
                'recipeId'    => $message->recipeId,
                'personCount' => $message->personCount,           
            ],
        );
    }
}