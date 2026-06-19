<?php

declare(strict_types=1);

namespace Inso\Els;

/**
 * Origin of an event. Server-side PHP code is almost always {@see Source::Server}.
 */
enum Source: string
{
    case Client = 'client';
    case Server = 'server';
}
