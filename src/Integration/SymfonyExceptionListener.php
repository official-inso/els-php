<?php

declare(strict_types=1);

namespace Inso\Els\Integration;

use Inso\Els\Client;
use Inso\Els\Level;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Symfony `kernel.exception` listener that forwards thrown exceptions to ELS.
 * Register as a service tagged `kernel.event_subscriber`:
 *
 *     services:
 *       Inso\Els\Integration\SymfonyExceptionListener:
 *         arguments: ['@els.client']
 *         tags: ['kernel.event_subscriber']
 *
 * Requires symfony/http-kernel (declared in composer "suggest", not a hard dep).
 */
final class SymfonyExceptionListener implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    public function __construct(private readonly Client $client)
    {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $this->client->captureException($event->getThrowable(), [
            'level' => Level::Error,
            'url' => $request->getUri(),
            'userAgent' => $request->headers->get('User-Agent'),
            'meta' => ['http.method' => $request->getMethod()],
        ]);
    }

    /** @return array<string,string> */
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onKernelException'];
    }
}
