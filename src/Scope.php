<?php

declare(strict_types=1);

namespace Inso\Els;

/**
 * Mutable, process-wide context merged into every captured entry: the current
 * user, default tags, and arbitrary meta. A {@see Client::child()} inherits a
 * copy so request-scoped bindings don't leak across requests.
 */
final class Scope
{
    /** @var array<string,mixed>|null */
    private ?array $user = null;

    /** @var array<string,scalar> */
    private array $tags = [];

    /** @var array<string,mixed> */
    private array $meta = [];

    /**
     * @param array<string,scalar> $tags
     * @param array<string,mixed>  $meta
     */
    public function __construct(array $tags = [], array $meta = [])
    {
        $this->tags = $tags;
        $this->meta = $meta;
    }

    /** @param array<string,mixed> $extra */
    public function setUser(?string $id, ?string $email = null, ?string $name = null, array $extra = []): void
    {
        if ($id === null && $email === null && $name === null && $extra === []) {
            $this->user = null;
            return;
        }
        $this->user = ['id' => $id, 'email' => $email, 'name' => $name, 'extra' => $extra];
    }

    public function clearUser(): void
    {
        $this->user = null;
    }

    public function setTag(string $key, bool|int|float|string $value): void
    {
        $this->tags[$key] = $value;
    }

    /** @param array<string,scalar> $tags */
    public function setTags(array $tags): void
    {
        $this->tags = array_merge($this->tags, $tags);
    }

    public function setExtra(string $key, mixed $value): void
    {
        $this->meta[$key] = $value;
    }

    /** @param array<string,mixed> $meta */
    public function mergeMeta(array $meta): void
    {
        $this->meta = array_merge($this->meta, $meta);
    }

    /** Apply this scope's context onto an entry (without overwriting explicit fields). */
    public function applyTo(ErrorEntry $entry): void
    {
        $meta = $entry->meta ?? [];

        foreach ($this->meta as $k => $v) {
            $meta[$k] ??= $v;
        }
        foreach ($this->tags as $k => $v) {
            $meta['tag.' . $k] ??= $v;
        }
        if ($this->user !== null) {
            $u = $this->user;
            if (! empty($u['id'])) {
                $meta['user.id'] ??= $u['id'];
            }
            if (! empty($u['email'])) {
                $meta['user.email'] ??= $u['email'];
            }
            if (! empty($u['name'])) {
                $meta['user.name'] ??= $u['name'];
            }
            /** @var array<string,mixed> $extra */
            $extra = $u['extra'] ?? [];
            foreach ($extra as $k => $v) {
                $meta['user.' . $k] ??= $v;
            }
        }

        $entry->meta = $meta === [] ? null : $meta;
    }

    public function fork(): self
    {
        $copy = new self($this->tags, $this->meta);
        $copy->user = $this->user;
        return $copy;
    }
}
