<?php

namespace Tests\Fixtures\Middleware;

use Beebmx\KirbyMiddleware\Request;
use Closure;
use Kirby\Cms\App as Kirby;
use Kirby\Exception\ErrorPageException;
use Kirby\Http\Response;

class ErrorPageMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (version_compare(Kirby::version(), '5.0.0', '<')) {
            throw new ErrorPageException([
                'fallback' => 'Unauthorized',
                'httpCode' => 401,
            ]);
        }

        throw new ErrorPageException(
            fallback: 'Unauthorized',
            httpCode: 401,
        );
    }
}
