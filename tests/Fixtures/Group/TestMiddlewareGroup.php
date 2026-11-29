<?php

namespace Tests\Fixtures\Group;

use Beebmx\KirbyMiddleware\MiddlewareGroups\MiddlewareGroup;
use Tests\Fixtures\Middleware\EmptyMiddleware;
use Tests\Fixtures\Middleware\OtherMiddleware;

class TestMiddlewareGroup extends MiddlewareGroup
{
    public string $name = 'empty';

    public string|array $routes = [
        'test/(:all)',
        'tests/(:num?)',
        'testing/specific/page',
    ];

    public array $group = [
        EmptyMiddleware::class,
        OtherMiddleware::class,
    ];
}
