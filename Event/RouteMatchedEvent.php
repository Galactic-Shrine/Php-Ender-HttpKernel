<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\HttpKernel\Event;

use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\Routing\RouteMatch;

final readonly class RouteMatchedEvent
{
    public function __construct(public Request $Request, public RouteMatch $Route) {}
}
