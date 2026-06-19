<?php

declare(strict_types=1);

namespace Inso\Els\Integration;

use Inso\Els\Client;
use Inso\Els\ErrorEntry;
use Inso\Els\Level as ElsLevel;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level as MonologLevel;
use Monolog\LogRecord;
use Throwable;

/**
 * Monolog (v3) handler that ships records to ELS. Drop it into any Monolog
 * stack — existing `$log->error(...)` calls start flowing to ELS unchanged.
 * If `context['exception']` is a Throwable, the full stack trace is captured.
 */
final class MonologHandler extends AbstractProcessingHandler
{
    public function __construct(
        private readonly Client $client,
        int|string|MonologLevel $level = MonologLevel::Warning,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        $context = $record->context;
        $extra = ['level' => self::mapLevel($record->level)];

        $meta = [];
        foreach ($context as $key => $value) {
            if ($key === 'exception' && $value instanceof Throwable) {
                continue;
            }
            $meta[$key] = $value;
        }
        if ($record->channel !== '') {
            $meta['logger'] = $record->channel;
        }
        foreach ($record->extra as $k => $v) {
            $meta['extra.' . $k] = $v;
        }
        if ($meta !== []) {
            $extra['meta'] = $meta;
        }

        $exception = $context['exception'] ?? null;
        if ($exception instanceof Throwable) {
            $extra['message'] = $record->message;
            $this->client->captureException($exception, $extra);
            return;
        }

        $entry = new ErrorEntry(message: $record->message);
        $entry->applyArray($extra);
        $this->client->capture($entry);
    }

    private static function mapLevel(MonologLevel $level): ElsLevel
    {
        return match ($level) {
            MonologLevel::Debug => ElsLevel::Debug,
            MonologLevel::Info, MonologLevel::Notice => ElsLevel::Info,
            MonologLevel::Warning => ElsLevel::Warning,
            MonologLevel::Error => ElsLevel::Error,
            MonologLevel::Critical, MonologLevel::Alert, MonologLevel::Emergency => ElsLevel::Critical,
        };
    }
}
