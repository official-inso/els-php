<?php

declare(strict_types=1);

namespace Inso\Els\Integration;

use Inso\Els\Client;
use Inso\Els\Context;
use Inso\Els\Level;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

/**
 * PSR-15 middleware: attaches request context to a child logger, optionally logs
 * completed requests, and captures any unhandled throwable (re-throwing it so
 * the application's own error handling still runs).
 */
final class Psr15Middleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Client $client,
        private readonly bool $logRequests = false,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $context = Context::fromPsrRequest($request);
        $logger = $this->client->child($context['meta'] ?? []);
        $started = microtime(true);

        try {
            $response = $handler->handle($request);
        } catch (Throwable $e) {
            $logger->captureException($e, [
                'level' => Level::Error,
                'url' => $context['url'] ?? null,
                'userAgent' => $context['userAgent'] ?? null,
                'durationMs' => (int) round((microtime(true) - $started) * 1000),
            ]);
            throw $e;
        }

        if ($this->logRequests) {
            $logger->info('request completed', [
                'level' => Level::Info,
                'url' => $context['url'] ?? null,
                'httpStatus' => $response->getStatusCode(),
                'durationMs' => (int) round((microtime(true) - $started) * 1000),
            ]);
        }

        return $response;
    }
}
