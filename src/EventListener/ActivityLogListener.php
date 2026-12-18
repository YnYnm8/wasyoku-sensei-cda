<?php

namespace App\EventListener;

use App\Event\FavoriteCreatedEvent;
use App\Service\ActivityLogService;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Enregistre dans l'historique (MongoDB) chaque favori créé.
 */
final class ActivityLogListener
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,   // 記録する係（12.1）
        private readonly LoggerInterface $logger,                  // エラーを書きとめる係
    ) {}

    // この印で、Symfony が「FavoriteCreatedEvent が出たら、このメソッドを呼ぶ」と覚えてくれる
    #[AsEventListener]
    public function onFavoriteCreated(FavoriteCreatedEvent $event): void
    {
        try {
               $this->activityLogService->log(
                'favorite_created',
                $event->user->getId(),
                [
                    'recipeId'    => $event->recipe->getId(),
                    'personCount' => $event->personCount,
                ],
            );
        } catch (\Throwable $exception) {
            // 記録に失敗しても、お気に入りの登録は止めない。エラーだけ書きとめる
            $this->logger->error('Échec de l\'enregistrement de l\'historique (favori).', [
                'exception' => $exception,
            ]);
        }
    }
}