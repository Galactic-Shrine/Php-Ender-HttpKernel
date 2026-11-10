<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel;

use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;

interface RequestHandlerInterface
{
    public function Handle(Request $Request): Response;
}
