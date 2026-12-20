<?php

namespace App\EventListener;

use App\Event\FavoriteCreatedEvent;
use App\Message\LogFavoriteCreated;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Quand un favori est créé, dépose un message pour l'enregistrer plus tard (asynchrone).
 */
final class ActivityLogListener
{
    public function __construct(
        private readonly MessageBusInterface $bus,          
    ) {}

    #[AsEventListener]
    public function onFavoriteCreated(FavoriteCreatedEvent $event): void
    {
        // 注文票を書いて、運ぶ係にわたすだけ。すぐ終わる
        $this->bus->dispatch(new LogFavoriteCreated(   
            $event->user->getId(),
            $event->recipe->getId(),                
            $event->personCount,
        ));
    }
}