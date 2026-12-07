<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpKernel;

use GalacticShrine\Ender\EventDispatcher\EventDispatcher;
use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;
use GalacticShrine\Ender\HttpKernel\Event\KernelExceptionEvent;
use GalacticShrine\Ender\HttpKernel\Event\RequestReceivedEvent;
use GalacticShrine\Ender\HttpKernel\Event\ResponseCreatedEvent;
use GalacticShrine\Ender\Routing\Router;
use GalacticShrine\Translation\Contracts\TranslatorInterface;
use GalacticShrine\Translation\Contracts\TranslatableMessage;
use GalacticShrine\Ender\Routing\Exception\RouteNotFoundException;
use GalacticShrine\Ender\Routing\Exception\MethodNotAllowedException;
use Throwable;

/** HTTP kernel with a PSR-15-like middleware model; no external middleware package. */
final class HttpKernel implements RequestHandlerInterface
{
    /** @var list<MiddlewareInterface> */
    private array $Middlewares = [];
    private ?string $RequestLocale = null;

    public function __construct(
        private readonly Router $Router,
        private readonly ?\Closure $ErrorLogger = null,
        private readonly ?EventDispatcher $Events = null,
        private readonly ?TranslatorInterface $Translator = null,
        private readonly string $Locale = 'en',
        private readonly ?\Closure $LocaleResolver = null,
    ) {}

    public function AddMiddleware(MiddlewareInterface $Middleware): void
    {
        $this->Middlewares[] = $Middleware;
    }

    public function Handle(Request $Request): Response
    {
        $PreviousLocale = $this->RequestLocale;
        try {
            $this->RequestLocale = $this->LocaleResolver === null ? $this->Locale : ($this->LocaleResolver)($Request);
            return $this->HandleRequest($Request);
        } finally {
            $this->RequestLocale = $PreviousLocale;
        }
    }

    public function Locale(): string
    {
        return $this->RequestLocale ?? $this->Locale;
    }

    private function HandleRequest(Request $Request): Response
    {
        try {
            $this->Events?->Dispatch(new RequestReceivedEvent($Request));
            $Response = $this->BuildPipeline()->Handle($Request);
        } catch (RouteNotFoundException) {
            $Response = new Response($this->Text('ender.http.not_found', 'Not Found'), 404);
        } catch (MethodNotAllowedException $Error) {
            $Response = new Response($Request->Method === 'OPTIONS' ? '' : $this->Text('ender.http.method_not_allowed', 'Method Not Allowed'),
                $Request->Method === 'OPTIONS' ? 204 : 405,
                ['allow' => implode(', ', $Error->Methods)]);
        } catch (\GalacticShrine\Ender\HttpFoundation\HttpException $Error) {
            $Event = new KernelExceptionEvent($Request, $Error);
            $this->Events?->Dispatch($Event);
            $Message = match ($Error->StatusCode) {
                404 => $this->Text('ender.http.not_found', 'Not Found'),
                403 => $this->Text('ender.http.access_denied', 'Access Denied'),
                default => $Error->StatusCode >= 500 ? $this->Text('ender.http.internal_server_error', 'Internal Server Error') : 'Request Failed',
            };
            $Response = $Event->Response ?? new Response($Message, $Error->StatusCode, $Error->Headers);
        } catch (Throwable $Error) {
            if ($this->ErrorLogger !== null) { ($this->ErrorLogger)($Error); }
            $Event = new KernelExceptionEvent($Request, $Error);
            $this->Events?->Dispatch($Event);
            $Response = $Event->Response ?? new Response($this->Text('ender.http.internal_server_error', 'Internal Server Error'), 500);
        }
        $Event = new ResponseCreatedEvent($Request, $Response);
        $this->Events?->Dispatch($Event);
        $Response = $Event->Response;
        if (strtoupper($Request->Method) === 'HEAD' || in_array($Response->StatusCode, [204, 304], true)) {
            $Response = clone $Response;
            $Response->Content = '';
        }
        return $Response;
    }

    private function Text(string $Key, string $Fallback): string
    {
        return (new TranslatableMessage($Key, [], $Fallback, 'http'))
            ->Render($this->Translator, $this->Locale());
    }

    private function BuildPipeline(): RequestHandlerInterface
    {
        $Handler = new class($this->Router, $this->Events) implements RequestHandlerInterface {
            public function __construct(private readonly Router $Router, private readonly ?EventDispatcher $Events) {}
            public function Handle(Request $Request): Response
            {
                $Route = $this->Router->Match($Request->Method, $Request->Path);
                $this->Events?->Dispatch(new \GalacticShrine\Ender\HttpKernel\Event\RouteMatchedEvent($Request, $Route));
                $Response = ($Route->Handler)($Request, $Route->Parameters);
                if (!$Response instanceof Response) {
                    throw new \LogicException('HTTP handlers must return an Ender Response.');
                }
                return $Response;
            }
        };
        foreach (array_reverse($this->Middlewares) as $Middleware) {
            $Handler = new class($Middleware, $Handler) implements RequestHandlerInterface {
                public function __construct(
                    private readonly MiddlewareInterface $Middleware,
                    private readonly RequestHandlerInterface $Next,
                ) {}
                public function Handle(Request $Request): Response
                {
                    return $this->Middleware->Process($Request, $this->Next);
                }
            };
        }
        return $Handler;
    }
}
