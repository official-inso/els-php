<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\Context;
use PHPUnit\Framework\TestCase;

final class ContextTest extends TestCase
{
    public function testFromServerExtractsRequestFields(): void
    {
        $fields = Context::fromServer([
            'HTTPS' => 'on',
            'HTTP_HOST' => 'example.com',
            'REQUEST_URI' => '/api/pay?x=1',
            'REQUEST_METHOD' => 'POST',
            'HTTP_USER_AGENT' => 'curl/8',
            'HTTP_ACCEPT_LANGUAGE' => 'ru-RU,ru;q=0.9,en;q=0.8',
            'HTTP_REFERER' => 'https://example.com/',
            'REMOTE_ADDR' => '203.0.113.7',
            'HTTP_X_REQUEST_ID' => 'req-1',
        ]);

        self::assertSame('https://example.com/api/pay?x=1', $fields['url']);
        self::assertSame('curl/8', $fields['userAgent']);
        self::assertSame('ru-RU', $fields['language']);
        self::assertSame('https://example.com/', $fields['referrer']);
        self::assertSame('POST', $fields['meta']['http.method']);
        self::assertSame('example.com', $fields['meta']['http.host']);
        self::assertSame('203.0.113.7', $fields['meta']['http.ip']);
        self::assertSame('req-1', $fields['meta']['http.requestId']);
    }

    public function testFromServerEmptyForCli(): void
    {
        $fields = Context::fromServer([]);
        self::assertArrayNotHasKey('url', $fields);
    }
}
