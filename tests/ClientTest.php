<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\Client;
use Inso\Els\ErrorEntry;
use Inso\Els\Level;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ClientTest extends TestCase
{
    /**
     * Build a client whose `beforeSend` hook records the final entry, so we can
     * assert enrichment without any network I/O. Returning null prevents
     * buffering (and therefore any flush).
     *
     * @param array<string,mixed> $extra
     */
    private function clientWithSpy(?ErrorEntry &$captured, array $extra = []): Client
    {
        return new Client(array_merge([
            'apiKey' => 'els_test',
            'appSlug' => 'test-app',
            'flushOnShutdown' => false,
            'registerHandlers' => false,
            'beforeSend' => function (ErrorEntry $e) use (&$captured): ?ErrorEntry {
                $captured = $e;
                return null; // do not buffer; we only inspect
            },
        ], $extra));
    }

    public function testEnrichmentDefaults(): void
    {
        $captured = null;
        $this->clientWithSpy($captured)->error('boom');

        self::assertInstanceOf(ErrorEntry::class, $captured);
        self::assertSame(Level::Error, $captured->level);
        self::assertSame('server', $captured->source?->value);
        self::assertSame('test-app', $captured->appSlug);
        self::assertSame('DEV', $captured->deploymentEnv);
        self::assertNotNull($captured->timestamp);
        self::assertStringStartsWith('els-', (string) $captured->sessionId);
    }

    public function testSetUserAddsMeta(): void
    {
        $captured = null;
        $client = $this->clientWithSpy($captured);
        $client->setUser('usr_1', 'a@b.co', 'Ann', ['plan' => 'pro']);
        $client->warning('hi');

        self::assertSame('usr_1', $captured?->meta['user.id'] ?? null);
        self::assertSame('a@b.co', $captured?->meta['user.email'] ?? null);
        self::assertSame('pro', $captured?->meta['user.plan'] ?? null);
    }

    public function testChildBindingsLandInMeta(): void
    {
        $captured = null;
        $client = $this->clientWithSpy($captured);
        $client->child(['requestId' => 'req-9'])->info('done');

        self::assertSame('req-9', $captured?->meta['requestId'] ?? null);
    }

    public function testMinLevelFiltersBeforeHook(): void
    {
        $captured = null;
        $client = $this->clientWithSpy($captured, ['minLevel' => Level::Error]);
        $client->info('ignored');

        self::assertNull($captured);
        self::assertSame(0, $client->getStats()->enqueued);
    }

    public function testBeforeSendReturningNullDrops(): void
    {
        $client = new Client([
            'apiKey' => 'els_test', 'appSlug' => 'a',
            'flushOnShutdown' => false, 'registerHandlers' => false,
            'beforeSend' => static fn (): ?ErrorEntry => null,
        ]);
        $client->error('x');
        self::assertSame(0, $client->getStats()->enqueued);
    }

    public function testCriticalBypassesSampling(): void
    {
        $captured = null;
        $client = $this->clientWithSpy($captured, ['sampleRate' => 0.0001]);
        $client->critical('always');

        self::assertInstanceOf(ErrorEntry::class, $captured);
        self::assertSame(Level::Critical, $captured->level);
    }

    public function testCaptureExceptionFillsStack(): void
    {
        $captured = null;
        $this->clientWithSpy($captured)->captureException(new RuntimeException('kaput'));

        self::assertSame('kaput', $captured?->message);
        self::assertNotEmpty($captured?->stack);
        self::assertSame('RuntimeException', $captured?->errorCategory);
    }
}
