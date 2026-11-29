<?php

use Beebmx\KirbyMiddleware\Facades\Middleware;
use Beebmx\KirbyMiddleware\Request;
use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Http\Response;
use Kirby\Http\Route;

return [
    'route:after' => function (Route $route, string $path, string $method, mixed $result, bool $final) {
        if ($final === false || ($route->env() !== 'site' && ! $result instanceof Page)) {
            return $result;
        }

        $request = App::instance()->request();

        Request::instance([
            'body' => $request->body(),
            'files' => $request->files(),
            'method' => $request->method(),
            'query' => $request->query(),
            'url' => $request->url(),
        ]);

        $response = Middleware::handle(
            Request::instance()
        );

        if ($response instanceof Response || $response instanceof Throwable) {
            return $response;
        }

        return $result;
    },
];
