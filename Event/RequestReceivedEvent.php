<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel\Event;

use GalacticShrine\Ender\HttpFoundation\Request;

final readonly class RequestReceivedEvent
{
    public function __construct(public Request $Request) {}
}
