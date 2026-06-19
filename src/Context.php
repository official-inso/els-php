<?php

declare(strict_types=1);

namespace Inso\Els;

/**
 * Extracts request context (url, user agent, language, referrer, plus a few
 * `http.*` meta keys) from a PHP `$_SERVER` array or a PSR-7 request. Sensitive
 * headers are never copied.
 */
final class Context
{
    /**
     * @param array<string,mixed> $server typically $_SERVER
     * @return array<string,mixed> fields suitable for ErrorEntry::applyArray()
     */
    public static function fromServer(array $server): array
    {
        $fields = [];

        $https = ($server['HTTPS'] ?? '') !== '' && $server['HTTPS'] !== 'off';
        $scheme = $https ? 'https' : 'http';
        $host = (string) ($server['HTTP_HOST'] ?? $server['SERVER_NAME'] ?? '');
        $uri = (string) ($server['REQUEST_URI'] ?? '');
        if ($host !== '' && $uri !== '') {
            $fields['url'] = $scheme . '://' . $host . $uri;
        } elseif ($uri !== '') {
            $fields['url'] = $uri;
        }

        if (isset($server['HTTP_USER_AGENT'])) {
            $fields['userAgent'] = (string) $server['HTTP_USER_AGENT'];
        }
        if (isset($server['HTTP_ACCEPT_LANGUAGE'])) {
            $fields['language'] = self::firstLanguage((string) $server['HTTP_ACCEPT_LANGUAGE']);
        }
        if (isset($server['HTTP_REFERER'])) {
            $fields['referrer'] = (string) $server['HTTP_REFERER'];
        }

        $meta = [];
        if (isset($server['REQUEST_METHOD'])) {
            $meta['http.method'] = (string) $server['REQUEST_METHOD'];
        }
        if ($host !== '') {
            $meta['http.host'] = $host;
        }
        $ip = $server['HTTP_X_FORWARDED_FOR'] ?? $server['REMOTE_ADDR'] ?? null;
        if ($ip !== null) {
            $meta['http.ip'] = trim(explode(',', (string) $ip)[0]);
        }
        $requestId = $server['HTTP_X_REQUEST_ID'] ?? null;
        if ($requestId !== null) {
            $meta['http.requestId'] = (string) $requestId;
        }
        if ($meta !== []) {
            $fields['meta'] = $meta;
        }

        return $fields;
    }

    /**
     * @param object $request a PSR-7 ServerRequestInterface (duck-typed to avoid a hard dep)
     * @return array<string,mixed>
     */
    public static function fromPsrRequest(object $request): array
    {
        if (! method_exists($request, 'getUri') || ! method_exists($request, 'getHeaderLine')) {
            return [];
        }
        $fields = [];
        $uri = $request->getUri();
        $fields['url'] = (string) $uri;

        $ua = (string) $request->getHeaderLine('User-Agent');
        if ($ua !== '') {
            $fields['userAgent'] = $ua;
        }
        $al = (string) $request->getHeaderLine('Accept-Language');
        if ($al !== '') {
            $fields['language'] = self::firstLanguage($al);
        }
        $ref = (string) $request->getHeaderLine('Referer');
        if ($ref !== '') {
            $fields['referrer'] = $ref;
        }

        $meta = [];
        if (method_exists($request, 'getMethod')) {
            $meta['http.method'] = (string) $request->getMethod();
        }
        if (is_object($uri) && method_exists($uri, 'getHost')) {
            $host = (string) $uri->getHost();
            if ($host !== '') {
                $meta['http.host'] = $host;
            }
        }
        $rid = (string) $request->getHeaderLine('X-Request-Id');
        if ($rid !== '') {
            $meta['http.requestId'] = $rid;
        }
        if ($meta !== []) {
            $fields['meta'] = $meta;
        }

        return $fields;
    }

    private static function firstLanguage(string $acceptLanguage): string
    {
        $first = explode(',', $acceptLanguage)[0];
        $first = explode(';', $first)[0];
        return trim($first);
    }
}
