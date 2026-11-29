<?php

namespace Beebmx\KirbyMiddleware\MiddlewareGroups;

use Beebmx\KirbyMiddleware\Middlewares\ValidateCsrfToken;

class WebMiddlewareGroup extends MiddlewareGroup
{
    public string|array $routes = '(:all)';

    public array $group = [
        ValidateCsrfToken::class,
    ];
}
