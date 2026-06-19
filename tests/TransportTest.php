<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\ErrorEntry;
use Inso\Els\Exception\TransportException;
use Inso\Els\Options;
use Inso\Els\Transport;
use PHPUnit\Framework\TestCase;

final class TransportTest extends TestCase
{
    private function transport(): Transport
    {
        // Port 9 (discard) on loopback refuses TCP quickly → deterministic, offline.
        return new Transport(Options::fromArray([
            'apiKey' => 'els_x',
            'appSlug' => 'a',
            'endpoint' => 'http://127.0.0.1:9',
            'maxRetries' => 0,
            'timeout' => 2,
        ]));
    }

    public function testSendBatchThrowsOnUnreachableServer(): void
    {
        $this->expectException(TransportException::class);
        $this->transport()->sendBatch([new ErrorEntry(message: 'x')]);
    }

    public function testHealthReturnsFalseWhenUnreachable(): void
    {
        self::assertFalse($this->transport()->health());
    }
}
