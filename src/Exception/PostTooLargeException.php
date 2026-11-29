<?php

namespace Beebmx\KirbyMiddleware\Exception;

use Kirby\Exception\Exception;

class PostTooLargeException extends Exception
{
    protected static string $defaultKey = 'postTooLarge';

    protected static string $defaultFallback = 'The request body is larger than the server allows.';

    protected static int $defaultHttpCode = 413;
}
