<?php

declare(strict_types=1);

namespace Inso\Els\Tests\Integration;

use Inso\Els\Client;
use Inso\Els\ErrorEntry;
use Inso\Els\Integration\Psr3Logger;
use Inso\Els\Level;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class Psr3LoggerTest extends TestCase
{
    private function spyClient(?ErrorEntry &$captured): Client
    {
        return new Client([
            'apiKey' => 'els_test', 'appSlug' => 'a',
            'flushOnShutdown' => false, 'registerHandlers' => false,
            'beforeSend' => function (ErrorEntry $e) use (&$captured): ?ErrorEntry {
                $captured = $e;
                return null;
            },
        ]);
    }

    public function testInterpolatesPlaceholders(): void
    {
        $captured = null;
        $logger = new Psr3Logger($this->spyClient($captured));
        $logger->warning('user {id} blocked', ['id' => 42]);

        self::assertSame('user 42 blocked', $captured?->message);
        self::assertSame(Level::Warning, $captured?->level);
        self::assertSame(42, $captured?->meta['id'] ?? null);
    }

    public function testExceptionInContextIsCaptured(): void
    {
        $captured = null;
        $logger = new Psr3Logger($this->spyClient($captured));
        $logger->error('failed', ['exception' => new RuntimeException('x')]);

        self::assertSame('failed', $captured?->message);
        self::assertNotEmpty($captured?->stack);
        self::assertSame('RuntimeException', $captured?->errorCategory);
    }
}
