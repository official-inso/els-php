<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\ErrorEntry;
use Inso\Els\Scope;
use PHPUnit\Framework\TestCase;

final class ScopeTest extends TestCase
{
    public function testApplyToMergesUserTagsAndMeta(): void
    {
        $scope = new Scope(['env' => 'prod'], ['build' => 7]);
        $scope->setUser('u1', 'u@e.co');

        $entry = new ErrorEntry(message: 'm');
        $scope->applyTo($entry);

        self::assertSame('u1', $entry->meta['user.id'] ?? null);
        self::assertSame('prod', $entry->meta['tag.env'] ?? null);
        self::assertSame(7, $entry->meta['build'] ?? null);
    }

    public function testApplyToDoesNotOverwriteExplicitMeta(): void
    {
        $scope = new Scope([], ['k' => 'scope']);
        $entry = new ErrorEntry(message: 'm', meta: ['k' => 'explicit']);
        $scope->applyTo($entry);

        self::assertSame('explicit', $entry->meta['k'] ?? null);
    }

    public function testForkIsIndependent(): void
    {
        $parent = new Scope();
        $parent->setTag('a', '1');
        $child = $parent->fork();
        $child->setTag('b', '2');

        $entry = new ErrorEntry(message: 'm');
        $parent->applyTo($entry);
        self::assertArrayNotHasKey('tag.b', $entry->meta ?? []);
    }
}
