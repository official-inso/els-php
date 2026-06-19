<?php

declare(strict_types=1);

namespace Inso\Els;

/**
 * Append-only disk spool (JSONL). When the network is unreachable, batches are
 * persisted here and replayed on the next flush — events survive restarts and
 * transient outages without growing memory unbounded.
 */
final class Spool
{
    private readonly string $path;

    public function __construct(private readonly Options $options)
    {
        $dir = $options->spoolDir ?? sys_get_temp_dir();
        // One file per app to avoid cross-app mixing on shared hosts.
        $this->path = rtrim($dir, '/') . '/.els-spool-' . substr(sha1($options->appSlug), 0, 8) . '.jsonl';
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * Persist a batch of payloads. Drops silently if the spool is at capacity
     * (bounded by maxSpoolBytes) — never throws.
     *
     * @param list<array<string,mixed>> $payloads
     */
    public function write(array $payloads): void
    {
        if ($payloads === [] || $this->options->maxSpoolBytes === 0) {
            return;
        }
        if (is_file($this->path) && filesize($this->path) >= $this->options->maxSpoolBytes) {
            return; // full — drop rather than grow unbounded
        }
        $lines = '';
        foreach ($payloads as $p) {
            $json = json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json !== false) {
                $lines .= $json . "\n";
            }
        }
        if ($lines === '') {
            return;
        }
        $fh = @fopen($this->path, 'ab');
        if ($fh === false) {
            return;
        }
        if (flock($fh, LOCK_EX)) {
            fwrite($fh, $lines);
            flock($fh, LOCK_UN);
        }
        fclose($fh);
    }

    /**
     * Atomically take everything currently spooled (renames the file first so
     * concurrent writers start a fresh spool) and return decoded payloads.
     *
     * @return list<array<string,mixed>>
     */
    public function drain(): array
    {
        if (! is_file($this->path)) {
            return [];
        }
        $tmp = $this->path . '.' . getmypid() . '.draining';
        if (! @rename($this->path, $tmp)) {
            return [];
        }
        $content = @file_get_contents($tmp);
        @unlink($tmp);
        if ($content === false || $content === '') {
            return [];
        }
        $out = [];
        foreach (explode("\n", $content) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                /** @var array<string,mixed> $decoded */
                $out[] = $decoded;
            }
        }
        return $out;
    }
}
