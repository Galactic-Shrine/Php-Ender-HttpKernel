<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel;

use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;
use GalacticShrine\Ender\Routing\Router;
use GalacticShrine\Ender\Routing\Exception\RouteNotFoundException;
use GalacticShrine\Ender\Routing\Exception\MethodNotAllowedException;
use Throwable;

/** Minimal HTTP kernel. Production middleware/security/listeners are future components. */
final readonly class HttpKernel
{
    public function __construct(private Router $Router, private ?\Closure $ErrorLogger = null) {}

    public function Handle(Request $Request): Response
    {
        try {
            $Route = $this->Router->Match($Request->Method, $Request->Path);
            $Response = ($Route->Handler)($Request, $Route->Parameters);
            if (!$Response instanceof Response) {
                throw new \LogicException('HTTP handlers must return an Ender Response.');
            }
            return $Response;
        } catch (RouteNotFoundException) {
            return new Response('Not Found', 404);
        } catch (MethodNotAllowedException $Error) {
            return new Response('Method Not Allowed', 405, ['allow' => implode(', ', $Error->Methods)]);
        } catch (Throwable $Error) {
            if ($this->ErrorLogger !== null) { ($this->ErrorLogger)($Error); }
            return new Response('Internal Server Error', 500);
        }
    }
}
