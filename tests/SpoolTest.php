<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\Options;
use Inso\Els\Spool;
use PHPUnit\Framework\TestCase;

final class SpoolTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/els-spool-test-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
    }

    public function testWriteThenDrainRoundTrip(): void
    {
        $spool = new Spool(Options::fromArray(['apiKey' => 'els_x', 'appSlug' => 'a', 'spoolDir' => $this->dir]));
        $spool->write([['message' => 'one'], ['message' => 'two']]);

        $drained = $spool->drain();
        self::assertCount(2, $drained);
        self::assertSame('one', $drained[0]['message']);

        // Drain is destructive — second drain is empty.
        self::assertSame([], $spool->drain());
    }

    public function testMaxSpoolBytesZeroDisablesWrite(): void
    {
        $spool = new Spool(Options::fromArray(['apiKey' => 'els_x', 'appSlug' => 'a', 'spoolDir' => $this->dir, 'maxSpoolBytes' => 0]));
        $spool->write([['message' => 'x']]);
        self::assertSame([], $spool->drain());
    }
}
