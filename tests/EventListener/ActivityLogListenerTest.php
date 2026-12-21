<?php

namespace App\Tests\EventListener;

use App\Entity\Recipe;
use App\Entity\User;
use App\Event\FavoriteCreatedEvent;
use App\EventListener\ActivityLogListener;
use App\Service\ActivityLogService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use App\Message\LogFavoriteCreated;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

class ActivityLogListenerTest extends TestCase
{

    // Unit test 1: the listener dispatches a message with the right ids
    public function testListenerDispatchesLogMessage(): void
    {
        // 1 Arrange(準備)：ここは昨日と同じ
        $user = $this->createStub(User::class);
        $user->method('getId')->willReturn(7);
        $recipe = $this->createStub(Recipe::class);
        $recipe->method('getId')->willReturn(12);
        $event = new FavoriteCreatedEvent($user, $recipe, 3);

        // Mock：バス。dispatch() が1回呼ばれて、注文票の中身が正しいか確かめる
        $bus = $this->createMock(MessageBusInterface::class);                  
        $bus->expects($this->once())
            ->method('dispatch')                                    
            ->with($this->callback(function (LogFavoriteCreated $message): bool {
                // 入り口の検査係：注文票を開けて調べる
                $this->assertSame(7, $message->userId);
                $this->assertSame(12, $message->recipeId);        
                $this->assertSame(3, $message->personCount);           
                return true;                                        // 全部正しければ、通してよし
            }))
            // dispatch() は「Envelope（包み）」を返す約束なので、Mock にも返させる
            ->willReturnCallback(fn (LogFavoriteCreated $message) => new Envelope($message));

        $listener = new ActivityLogListener($bus);

        // 2 Act(実行)
        $listener->onFavoriteCreated($event);

        // 3 Assert(検証)：Mock の expects と callback が確かめてくれる
    }
   

  
}