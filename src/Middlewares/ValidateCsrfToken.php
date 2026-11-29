<?php

namespace Beebmx\KirbyMiddleware\Middlewares;

use Beebmx\KirbyMiddleware\Exception\TokenMismatchException;
use Beebmx\KirbyMiddleware\Request;
use Closure;
use Kirby\Cms\App;

class ValidateCsrfToken
{
    public function handle(Request $request, Closure $next)
    {
        if ($this->isReading($request) || $this->inExceptArray($request) || $this->tokensMatch($request)) {
            return $next($request);
        }

        throw new TokenMismatchException('CSRF token mismatch.');
    }

    protected function isReading(Request $request): bool
    {
        return in_array(strtoupper($request->method()), ['HEAD', 'GET', 'OPTIONS']);
    }

    protected function tokensMatch(Request $request): bool
    {
        $token = $this->getTokenFromRequest($request);

        return is_string(App::instance()->session()->get('kirby.csrf'))
            && is_string($token)
            && App::instance()->csrf($token);
    }

    protected function getTokenFromRequest(Request $request): ?string
    {
        return $this->getTokenFromFieldRequest($request) ?: $this->getTokenFromRequestHeader($request);
    }

    protected function getTokenFromFieldRequest(Request $request): ?string
    {
        $field = $this->guessTokenFieldFromRequest($request);

        return $field
            ? $request->get($field)
            : null;
    }

    protected function getTokenFromRequestHeader(Request $request): ?string
    {
        $header = $this->guessTokenFromRequestHeader($request);

        return $header
            ? $request->header($header)
            : null;
    }

    protected function guessTokenFieldFromRequest(Request $request): ?string
    {
        return match (true) {
            array_key_exists('csrf', $request->data()) => 'csrf',
            array_key_exists('csrf-token', $request->data()) => 'csrf-token',
            array_key_exists('x-csrf', $request->data()) => 'x-csrf',
            array_key_exists('x-csrf-token', $request->data()) => 'x-csrf-token',
            array_key_exists('_token', $request->data()) => '_token',
            default => null,
        };
    }

    protected function guessTokenFromRequestHeader(Request $request): ?string
    {
        // Kirby normalizes header names (e.g. `X-Csrf-Token`), so compare them case-insensitively
        $headers = array_change_key_case($request->headers());

        foreach (['x-csrf', 'x-csrf-token', 'x-xsrf-token'] as $header) {
            if (array_key_exists($header, $headers)) {
                return $header;
            }
        }

        return null;
    }

    protected function inExceptArray(Request $request): bool
    {
        foreach ($this->getExcludedPaths() as $except) {
            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if ($request->urlIs($except)) {
                return true;
            }
        }

        return false;
    }

    protected function getExcludedPaths(): array
    {
        $exceptions = array_change_key_case(App::instance()->option('beebmx.middleware.exceptions', []));

        return array_key_exists('csrf', $exceptions)
            ? $exceptions['csrf']
            : [];
    }
}
