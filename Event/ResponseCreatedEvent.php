<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel\Event;

use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;

final class ResponseCreatedEvent
{
    public function __construct(public readonly Request $Request, public Response $Response) {}
}
