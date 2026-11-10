<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel\Event;

use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;
use Throwable;

final class KernelExceptionEvent
{
    public ?Response $Response = null;
    public function __construct(public readonly Request $Request, public readonly Throwable $Error) {}
}
