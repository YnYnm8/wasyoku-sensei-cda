<?php

namespace App\Tests\Double;

use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;
use Symfony\Component\Mercure\ProtocolVersion;
use Symfony\Component\Mercure\Update;

/**
 * Faux hub Mercure pour les tests : il ne publie rien, il garde les mises à jour reçues.
 */


final class SpyHub implements HubInterface
{
  /** @var Update[] 送られてきた封筒を書きとめるメモ帳（壁に貼ってある） */
    public static array $published = [];

    public function publish(Update $update): string
    {
        self::$published[] = $update;
        return 'test-id';
    }

    // ↓ ここから下は「本物と同じ形にするため」だけのもの。テストでは使わない。

    public function getPublicUrl(): string
    {
        return 'http://localhost/.well-known/mercure';
    }

    public function getFactory(): ?TokenFactoryInterface
    {
        return null;
    }

    public function getProtocolVersion(): ProtocolVersion
    {
        return ProtocolVersion::cases()[0];
    }

    public function getCookieName(): string
    {
        return 'mercureAuthorization';
    }
}