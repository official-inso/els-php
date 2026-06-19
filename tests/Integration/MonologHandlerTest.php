<?php

declare(strict_types=1);

namespace Inso\Els\Tests\Integration;

use Inso\Els\Client;
use Inso\Els\ErrorEntry;
use Inso\Els\Integration\MonologHandler;
use Inso\Els\Level;
use Monolog\Level as MonologLevel;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MonologHandlerTest extends TestCase
{
    public function testErrorRecordWithExceptionIsCaptured(): void
    {
        $captured = null;
        $client = new Client([
            'apiKey' => 'els_test', 'appSlug' => 'a',
            'flushOnShutdown' => false, 'registerHandlers' => false,
            'beforeSend' => function (ErrorEntry $e) use (&$captured): ?ErrorEntry {
                $captured = $e;
                return null;
            },
        ]);

        $log = new Logger('app');
        $log->pushHandler(new MonologHandler($client, MonologLevel::Debug));
        $log->error('checkout failed', ['orderId' => 'ORD-7', 'exception' => new RuntimeException('boom')]);

        self::assertInstanceOf(ErrorEntry::class, $captured);
        self::assertSame('checkout failed', $captured->message);
        self::assertSame(Level::Error, $captured->level);
        self::assertSame('RuntimeException', $captured->errorCategory);
        self::assertSame('ORD-7', $captured->meta['orderId'] ?? null);
        self::assertSame('app', $captured->meta['logger'] ?? null);
    }

    public function testWarningWithoutExceptionBecomesMessage(): void
    {
        $captured = null;
        $client = new Client([
            'apiKey' => 'els_test', 'appSlug' => 'a',
            'flushOnShutdown' => false, 'registerHandlers' => false,
            'beforeSend' => function (ErrorEntry $e) use (&$captured): ?ErrorEntry {
                $captured = $e;
                return null;
            },
        ]);

        $log = new Logger('app');
        $log->pushHandler(new MonologHandler($client, MonologLevel::Debug));
        $log->warning('disk almost full');

        self::assertSame('disk almost full', $captured?->message);
        self::assertSame(Level::Warning, $captured?->level);
    }
}
