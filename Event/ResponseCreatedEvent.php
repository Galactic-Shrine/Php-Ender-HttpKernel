<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel\Event;

use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;

final class ResponseCreatedEvent
{
    /** The default error flag excludes responses supplied by middleware, controllers or exception listeners. */
    public function __construct(
        public readonly Request $Request,
        public Response $Response,
        public readonly bool $IsDefaultError = false,
    ) {}
}
