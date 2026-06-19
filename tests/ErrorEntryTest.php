<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\ErrorEntry;
use Inso\Els\Level;
use Inso\Els\Source;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ErrorEntryTest extends TestCase
{
    public function testToPayloadOmitsNullsAndMapsEnums(): void
    {
        $entry = new ErrorEntry(message: 'boom', level: Level::Error, source: Source::Server);
        $payload = $entry->toPayload();

        self::assertSame('boom', $payload['message']);
        self::assertSame('error', $payload['level']);
        self::assertSame('server', $payload['source']);
        self::assertArrayNotHasKey('url', $payload);
        self::assertArrayNotHasKey('meta', $payload);
    }

    public function testTruncatesMessageToLimit(): void
    {
        $entry = new ErrorEntry(message: str_repeat('x', 20_000));
        self::assertSame(10_000, mb_strlen($entry->toPayload()['message']));
    }

    public function testFromThrowableCapturesStackAndCategoryAndCauses(): void
    {
        $root = new RuntimeException('root cause');
        $e = new RuntimeException('outer failure', 0, $root);

        $entry = ErrorEntry::fromThrowable($e, ['level' => Level::Critical, 'url' => '/x']);
        $payload = $entry->toPayload();

        self::assertSame('outer failure', $payload['message']);
        self::assertSame('critical', $payload['level']);
        self::assertSame('/x', $payload['url']);
        self::assertSame('RuntimeException', $payload['errorCategory']);
        self::assertNotEmpty($payload['stack']);
        self::assertContains('root cause', $payload['meta']['error.causes']);
    }

    public function testFromPayloadRoundTripDropsTraceId(): void
    {
        $original = new ErrorEntry(message: 'hi', level: Level::Warning);
        $original->traceId = 'should-be-dropped';
        $original->meta = ['k' => 'v'];

        $rebuilt = ErrorEntry::fromPayload($original->toPayload());
        $payload = $rebuilt->toPayload();

        self::assertSame('hi', $payload['message']);
        self::assertSame('warning', $payload['level']);
        self::assertSame('v', $payload['meta']['k']);
        self::assertArrayNotHasKey('traceId', $payload);
    }

    public function testApplyArrayRoutesUnknownKeysToMeta(): void
    {
        $entry = new ErrorEntry(message: 'm');
        $entry->applyArray(['orderId' => 'ORD-1', 'httpStatus' => 500]);
        $payload = $entry->toPayload();

        self::assertSame(500, $payload['httpStatus']);
        self::assertSame('ORD-1', $payload['meta']['orderId']);
    }
}
