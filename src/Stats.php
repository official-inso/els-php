<?php

declare(strict_types=1);

namespace Inso\Els;

/**
 * Runtime counters for a client instance. Cheap to read; snapshot via
 * {@see Client::getStats()}.
 */
final class Stats
{
    public function __construct(
        public int $enqueued = 0,
        public int $dropped = 0,
        public int $sent = 0,
        public int $failed = 0,
        public int $sampled = 0,
    ) {
    }

    /** @return array<string,int> */
    public function toArray(): array
    {
        return [
            'enqueued' => $this->enqueued,
            'dropped' => $this->dropped,
            'sent' => $this->sent,
            'failed' => $this->failed,
            'sampled' => $this->sampled,
        ];
    }
}
