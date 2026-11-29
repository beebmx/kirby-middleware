<?php

use Beebmx\KirbyMiddleware\Exception\TokenMismatchException;
use Beebmx\KirbyMiddleware\Middlewares\ValidateCsrfToken;
use Beebmx\KirbyMiddleware\Request;
use Kirby\Cms\App;
use Kirby\Filesystem\Dir;
use Kirby\Toolkit\Str;

beforeEach(function () {
    if (Str::endsWith(App::instance()->roots()->index(), 'tmp/token') && Dir::exists(fixtures('tmp/token'))) {
        App::instance()->session()->destroy();
    }
});

describe('basic', function () {
    it('wont throw an error if a requests is made from reading methods and token is not present', function () {
        $request = new Request([
            'method' => 'GET',
        ]);

        $middleware = new ValidateCsrfToken;
        $middleware->handle($request, fn (Request $request) => $request);
    })->throwsNoExceptions();

    it('throw an error if a requests is made from required methods and token is not present', function () {
        App(roots: ['index' => fixtures('tmp/token')]);

        $request = new Request([
            'method' => 'POST',
        ]);

        $middleware = new ValidateCsrfToken;
        $middleware->handle($request, fn (Request $request) => $request);
    })->throws(TokenMismatchException::class);
});

describe('validation', function () {
    it('validate token from request content', function (string $field) {
        $kirby = App(roots: ['index' => fixtures('tmp/token')]);

        $request = new Request([
            'method' => 'POST',
            'body' => [$field => $kirby->csrf()],
        ]);

        $middleware = new ValidateCsrfToken;
        $middleware->handle($request, fn (Request $request) => $request);
    })
        ->with(['csrf', 'csrf-token', 'x-csrf', 'x-csrf-token', '_token'])
        ->throwsNoExceptions();

    it('validate token from request headers', function (string $header) {
        $kirby = App(roots: ['index' => fixtures('tmp/token')], server: [$header => 'header-token']);
        $kirby->session()->set('kirby.csrf', 'header-token');

        $request = new Request([
            'method' => 'POST',
        ]);

        $middleware = new ValidateCsrfToken;
        $middleware->handle($request, fn (Request $request) => $request);
    })
        ->with(['HTTP_X_CSRF', 'HTTP_X_CSRF_TOKEN', 'HTTP_X_XSRF_TOKEN'])
        ->throwsNoExceptions();

    it('throw an error if the token in the request header is invalid', function () {
        $kirby = App(roots: ['index' => fixtures('tmp/token')], server: ['HTTP_X_CSRF_TOKEN' => 'invalid-token']);
        $kirby->session()->set('kirby.csrf', 'header-token');

        $request = new Request([
            'method' => 'POST',
        ]);

        $middleware = new ValidateCsrfToken;
        $middleware->handle($request, fn (Request $request) => $request);
    })->throws(TokenMismatchException::class);
});

describe('options', function () {
    it('can ignore paths', function () {
        $kirby = App(options: [
            'beebmx.middleware.exceptions' => [
                'csrf' => [
                    'test',
                    'blog',
                ],
            ],
        ], request: ['method' => 'POST', 'url' => '/test',
        ], children: [['slug' => 'home'], ['slug' => 'test'],
        ], roots: ['index' => fixtures('tmp/token')]);

        $kirby->page('test')->render();
    })->throwsNoExceptions();

    it('can ignore any of the listed paths', function (string $path) {
        App(options: [
            'beebmx.middleware.exceptions' => [
                'csrf' => ['payment', 'blog', 'test'],
            ],
        ], roots: ['index' => fixtures('tmp/token')]);

        $request = new Request([
            'method' => 'POST',
            'url' => "https://example.com/{$path}",
        ]);

        (new ValidateCsrfToken)->handle($request, fn (Request $request) => $request);
    })
        ->with(['payment', 'blog', 'test'])
        ->throwsNoExceptions();

    it('can ignore paths with wildcards', function () {
        App(options: [
            'beebmx.middleware.exceptions' => [
                'csrf' => ['webhooks/*'],
            ],
        ], roots: ['index' => fixtures('tmp/token')]);

        $request = new Request([
            'method' => 'POST',
            'url' => 'https://example.com/webhooks/stripe',
        ]);

        (new ValidateCsrfToken)->handle($request, fn (Request $request) => $request);
    })->throwsNoExceptions();

    it('still validates paths that are not listed', function () {
        App(options: [
            'beebmx.middleware.exceptions' => [
                'csrf' => ['payment', 'webhooks/*'],
            ],
        ], roots: ['index' => fixtures('tmp/token')]);

        $request = new Request([
            'method' => 'POST',
            'url' => 'https://example.com/contact',
        ]);

        (new ValidateCsrfToken)->handle($request, fn (Request $request) => $request);
    })->throws(TokenMismatchException::class);
});

afterAll(function () {
    Dir::remove(fixtures('tmp/site'));
    Dir::remove(fixtures('tmp/token'));
});
