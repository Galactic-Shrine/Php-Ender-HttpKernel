<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel;

use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;

interface MiddlewareInterface
{
    public function Process(Request $Request, RequestHandlerInterface $Handler): Response;
}
