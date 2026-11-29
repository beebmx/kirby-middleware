<?php

use Beebmx\KirbyMiddleware\Middleware;
use Beebmx\KirbyMiddleware\Request;
use Kirby\Cms\App as Kirby;

beforeEach(function () {
    Middleware::destroy();
    Request::destroy();

    $this->controller = $controller = new stdClass;
    $controller->runs = 0;

    $this->site = fn (array $request = [], array $options = [], array $routes = []) => App(
        options: array_merge([
            'beebmx.middleware.routes' => [
                'auth' => ['secret'],
                'guest' => ['login'],
            ],
            'routes' => $routes,
        ], $options),
        request: $request,
        children: [
            ['slug' => 'home', 'template' => 'default', 'content' => ['title' => 'Home']],
            ['slug' => 'secret', 'template' => 'default', 'content' => ['title' => 'Top secret']],
            ['slug' => 'login', 'template' => 'default', 'content' => ['title' => 'Login form']],
            ['slug' => 'contact', 'template' => 'default', 'content' => ['title' => 'Contact']],
        ],
        controllers: [
            'default' => function () use ($controller) {
                $controller->runs++;

                return [];
            },
        ],
    );
});

describe('auth', function () {
    it('redirects guests away from protected pages without rendering them', function () {
        $kirby = ($this->site)(['url' => 'https://example.com/secret']);

        $response = $kirby->render('secret');

        expect($response->code())->toBe(302)
            ->and((string) $response->header('Location'))->toEndWith('login')
            ->and($response->body())->not->toContain('Top secret')
            ->and($this->controller->runs)->toBe(0);
    });

    it('renders protected pages for authenticated users', function () {
        $kirby = ($this->site)(['url' => 'https://example.com/secret']);

        $response = $kirby->impersonate('kirby', fn () => $kirby->render('secret'));

        expect($response->code())->toBe(200)
            ->and($response->body())->toBe('Top secret')
            ->and($this->controller->runs)->toBe(1);
    });

    it('protects pages returned by custom routes', function () {
        $kirby = ($this->site)(['url' => 'https://example.com/secret'], routes: [
            [
                'pattern' => 'secret',
                'action' => fn () => Kirby::instance()->page('secret'),
            ],
        ]);

        $response = $kirby->render('secret');

        expect($response->code())->toBe(302)
            ->and($response->body())->not->toContain('Top secret')
            ->and($this->controller->runs)->toBe(0);
    });
});

describe('guest', function () {
    it('redirects authenticated users away from guest pages without rendering them', function () {
        $kirby = ($this->site)(['url' => 'https://example.com/login']);

        $response = $kirby->impersonate('kirby', fn () => $kirby->render('login'));

        expect($response->code())->toBe(302)
            ->and((string) $response->header('Location'))->toEndWith('dashboard')
            ->and($response->body())->not->toContain('Login form')
            ->and($this->controller->runs)->toBe(0);
    });
});

describe('csrf', function () {
    it('rejects a request without a token before the page controller runs', function () {
        $kirby = ($this->site)([
            'method' => 'POST',
            'url' => 'https://example.com/contact',
            'body' => ['message' => 'hello'],
        ]);

        $response = $kirby->render('contact', 'POST');

        expect($response->code())->toBe(400)
            ->and($response->body())->toBe('CSRF token mismatch.')
            ->and($this->controller->runs)->toBe(0);
    });

    it('runs the page controller when the token is valid', function () {
        $kirby = ($this->site)([
            'method' => 'POST',
            'url' => 'https://example.com/contact',
            'body' => ['message' => 'hello', 'csrf' => 'valid-token'],
        ]);

        $kirby->session()->set('kirby.csrf', 'valid-token');

        $response = $kirby->render('contact', 'POST');

        $kirby->session()->destroy();

        expect($response->code())->toBe(200)
            ->and($response->body())->toBe('Contact')
            ->and($this->controller->runs)->toBe(1);
    });
});

describe('routing', function () {
    it('runs the middleware once per request when a route passes to the next one', function () {
        $runs = 0;

        $kirby = ($this->site)(['url' => 'https://example.com/contact'], options: [
            'beebmx.middleware.global' => [
                function (Request $request, Closure $next) use (&$runs) {
                    $runs++;

                    return $next($request);
                },
            ],
        ], routes: [
            [
                'pattern' => 'contact',
                'action' => function () {
                    $this->next();
                },
            ],
        ]);

        expect($kirby->render('contact')->code())->toBe(200)
            ->and($runs)->toBe(1);
    });

    it('skips custom routes that do not return a page', function () {
        $kirby = ($this->site)(['url' => 'https://example.com/secret'], routes: [
            [
                'pattern' => 'secret',
                'action' => fn () => 'custom response',
            ],
        ]);

        expect($kirby->render('secret'))
            ->code()->toBe(200)
            ->body()->toBe('custom response');
    });
});
