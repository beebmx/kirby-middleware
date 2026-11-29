<?php

namespace Beebmx\KirbyMiddleware\MiddlewareGroups;

use Beebmx\KirbyMiddleware\Concerns\MergeRoutes;
use Beebmx\KirbyMiddleware\Middlewares\RedirectIfAuthenticated;

class GuestMiddlewareGroup extends MiddlewareGroup
{
    use MergeRoutes;

    protected static array $groupRoutes = [];

    public array $group = [
        RedirectIfAuthenticated::class,
    ];

    public static function setRoutes(array $routes = []): void
    {
        static::$groupRoutes = $routes;
    }
}
