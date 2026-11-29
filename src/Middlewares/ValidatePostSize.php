<?php

namespace Beebmx\KirbyMiddleware\Middlewares;

use Beebmx\KirbyMiddleware\Exception\PostTooLargeException;
use Beebmx\KirbyMiddleware\Request;
use Closure;
use Kirby\Http\Environment;

class ValidatePostSize
{
    /**
     * @throws PostTooLargeException
     */
    public function handle(Request $request, Closure $next)
    {
        $max = $this->postMaxSize();

        if ($max > 0 && $this->contentLength() > $max) {
            throw new PostTooLargeException;
        }

        return $next($request);
    }

    protected function contentLength(): int
    {
        return (int) Environment::getGlobally('CONTENT_LENGTH', 0);
    }

    /**
     * The `post_max_size` ini value in bytes; `0` means unlimited.
     */
    protected function postMaxSize(): int
    {
        return ini_parse_quantity((string) ini_get('post_max_size'));
    }
}
