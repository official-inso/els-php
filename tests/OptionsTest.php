<?php

declare(strict_types=1);

namespace Inso\Els\Tests;

use Inso\Els\Exception\ConfigException;
use Inso\Els\Level;
use Inso\Els\Options;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    public function testRequiresApiKey(): void
    {
        $this->expectException(ConfigException::class);
        Options::fromArray(['appSlug' => 'app']);
    }

    public function testRequiresAppSlug(): void
    {
        $this->expectException(ConfigException::class);
        Options::fromArray(['apiKey' => 'els_x']);
    }

    public function testRejectsInvalidEndpoint(): void
    {
        $this->expectException(ConfigException::class);
        Options::fromArray(['apiKey' => 'els_x', 'appSlug' => 'a', 'endpoint' => 'ftp://x']);
    }

    public function testDefaults(): void
    {
        $o = Options::fromArray(['apiKey' => 'els_x', 'appSlug' => 'a']);
        self::assertSame(Options::DEFAULT_ENDPOINT, $o->endpoint);
        self::assertSame('DEV', $o->deploymentEnv);
        self::assertSame('bearer', $o->authHeader);
        self::assertSame(50, $o->batchSize);
        self::assertSame(Level::Error, $o->defaultLevel);
        self::assertSame(1.0, $o->sampleRate);
    }

    public function testEnvironmentAndReleaseAliases(): void
    {
        $o = Options::fromArray(['apiKey' => 'els_x', 'appSlug' => 'a', 'environment' => 'PRODUCTION', 'release' => '1.2.3']);
        self::assertSame('PRODUCTION', $o->deploymentEnv);
        self::assertSame('1.2.3', $o->appVersion);
    }

    public function testInvalidSampleRateFallsBackToOne(): void
    {
        $o = Options::fromArray(['apiKey' => 'els_x', 'appSlug' => 'a', 'sampleRate' => 5.0]);
        self::assertSame(1.0, $o->sampleRate);
    }
}
