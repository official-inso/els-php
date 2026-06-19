<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\Level;
use PHPUnit\Framework\TestCase;

final class LevelTest extends TestCase
{
    public function testPriorityOrdering(): void
    {
        self::assertLessThan(Level::Critical->priority(), Level::Error->priority());
        self::assertLessThan(Level::Error->priority(), Level::Warning->priority());
        self::assertLessThan(Level::Warning->priority(), Level::Info->priority());
        self::assertLessThan(Level::Info->priority(), Level::Debug->priority());
    }

    public function testTryFromName(): void
    {
        self::assertSame(Level::Warning, Level::tryFromName('WARNING'));
        self::assertSame(Level::Critical, Level::tryFromName('critical'));
        self::assertNull(Level::tryFromName('nope'));
        self::assertNull(Level::tryFromName(null));
        self::assertNull(Level::tryFromName(''));
    }
}
