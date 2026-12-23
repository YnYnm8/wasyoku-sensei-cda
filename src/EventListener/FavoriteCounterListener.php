<?php

namespace App\EventListener;

use App\Event\FavoriteCreatedEvent;
use App\Repository\FavoriteRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

/**
 * Quand un favori est créé, publie le nouveau nombre de favoris de la recette (Mercure).
 */
final class FavoriteCounterListener
{
    public function __construct(
        private readonly HubInterface $hub,                     // 送る道具（館内放送のマイク）
        private readonly FavoriteRepository $favoriteRepository,          // ← 空欄1：数える道具
        private readonly LoggerInterface $logger,               // エラーを書きとめる係
    ) {}

    #[AsEventListener]
    public function onFavoriteCreated(FavoriteCreatedEvent $event): void
    {
        $recipe = $event->recipe;

        try {
            // 今の合計を数える
            $count = $this->favoriteRepository->count(['recipe' => $recipe]);   // ← 空欄2

            // 「レシピ12の♥チャンネル」に、合計を放送する
            $this->hub->publish(new Update(
                '/recipes/' . $recipe->getId() . '/favorites',     // チャンネル（トピック）の名前
                json_encode(['count' => $count]),                // ← 空欄3：送る中身
            ));
        } catch (\Throwable $exception) {
            // ハブが止まっていても、お気に入りの登録は止めない
            $this->logger->error('Échec de la publication du compteur de favoris.', [
                'exception' => $exception,
            ]);
        }
    }
}