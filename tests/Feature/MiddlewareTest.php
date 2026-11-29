<?php

use Beebmx\KirbyMiddleware\Middleware;
use Beebmx\KirbyMiddleware\Request;
use Kirby\Exception\ErrorPageException;
use Tests\Fixtures\Middleware\ErrorPageMiddleware;

beforeEach(function () {
    Middleware::destroy();
    Request::destroy();
});

describe('basic', function () {
    it('renders the error page when a middleware throws while routing a page', function () {
        $kirby = App(children: [
            ['slug' => 'home'],
        ]);

        Middleware::instance()
            ->append(ErrorPageMiddleware::class);

        expect($kirby->render(''))
            ->code()->toBe(401)
            ->body()->toBe('Unauthorized');
    });

    it('preserves the message and status of middleware exceptions', function () {
        App();

        $response = Middleware::instance()
            ->append(ErrorPageMiddleware::class)
            ->handle(new Request);

        expect($response)
            ->toBeInstanceOf(ErrorPageException::class)
            ->and($response->getMessage())->toBe('Unauthorized')
            ->and($response->getHttpCode())->toBe(401);
    });

    it('runs middleware through the Kirby site router', function () {
        $kirby = App(request: [
            'method' => 'GET',
            'url' => '/home',
            'query' => ['search' => '  Kirby  '],
        ], children: [
            ['slug' => 'home'],
        ]);

        $kirby->call('home', 'GET');

        expect(Request::instance()->get('search'))->toBe('Kirby')
            ->and($kirby->request()->get('search'))->toBe('  Kirby  ');
    });
});

describe('options', function () {
    it('can disabled middleware functionality', function () {
        $kirby = App(options: [
            'beebmx.middleware.enabled' => false,
        ], children: [
            ['slug' => 'home'],
        ]);

        Middleware::instance()
            ->append(ErrorPageMiddleware::class);

        expect($kirby->render(''))
            ->code()->toBe(200);
    });
});
