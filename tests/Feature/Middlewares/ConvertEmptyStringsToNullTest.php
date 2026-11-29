<?php

use Beebmx\KirbyMiddleware\Middleware;
use Beebmx\KirbyMiddleware\Middlewares\ConvertEmptyStringsToNull;
use Beebmx\KirbyMiddleware\Request;

describe('basic', function () {
    beforeEach(function () {
        $this->kirby = App(request: [
            'body' => [
                'title' => 'This is a body title',
                'empty' => '',
                'spaces' => ' ',
                'zero' => '0',
                'ignored' => '',
                'nested' => [
                    'empty' => '',
                    'filled' => 'value',
                ],
            ],
            'query' => [
                'title' => 'This is a query title',
                'empty' => '',
                'ignored' => '',
            ],
        ]);

        $this->request = new Request([
            'method' => $this->kirby->request()->method(),
            'body' => $this->kirby->request()->body(),
            'query' => $this->kirby->request()->query(),
            'url' => $this->kirby->request()->url(),
        ]);

        $this->middleware = new ConvertEmptyStringsToNull;
    });

    it('keeps filled strings in body and query', function () {
        $this->middleware->handle($this->request, function (Request $request) {
            expect($request)
                ->body()->get('title')->toBe('This is a body title')
                ->query()->get('title')->toBe('This is a query title');
        });
    });

    it('converts empty strings in body to null', function () {
        $this->middleware->handle($this->request, function (Request $request) {
            expect($request->body()->data())
                ->toHaveKey('empty')
                ->and($request->body()->data()['empty'])
                ->toBeNull();
        });
    });

    it('converts empty strings in query to null', function () {
        $this->middleware->handle($this->request, function (Request $request) {
            expect($request->query()->data())
                ->toHaveKey('empty')
                ->and($request->query()->data()['empty'])
                ->toBeNull();
        });
    });

    it('converts empty strings in nested inputs to null', function () {
        $this->middleware->handle($this->request, function (Request $request) {
            expect($request->body()->data()['nested'])
                ->toBe(['empty' => null, 'filled' => 'value']);
        });
    });

    it('does not convert whitespace or falsy strings', function () {
        $this->middleware->handle($this->request, function (Request $request) {
            expect($request)
                ->body()->get('spaces')->toBe(' ')
                ->body()->get('zero')->toBe('0');
        });
    });

    it('wont convert a specific input set statically', function () {
        ConvertEmptyStringsToNull::except(['ignored']);

        $this->middleware->handle($this->request, function (Request $request) {
            expect($request)
                ->body()->get('ignored')->toBe('')
                ->query()->get('ignored')->toBe('');
        });
    });
});

describe('options', function () {
    it('can ignore inputs', function () {
        $kirby = App(options: [
            'beebmx.middleware.exceptions' => [
                'empty' => [
                    'kept',
                ],
            ],
        ], request: [
            'body' => [
                'kept' => '',
                'other' => '',
            ],
        ]);

        $request = new Request([
            'body' => $kirby->request()->body(),
        ]);

        (new ConvertEmptyStringsToNull)->handle($request, function (Request $request) {
            expect($request->body()->data())
                ->toBe(['kept' => '', 'other' => null]);
        });
    });
});

describe('global', function () {
    it('converts whitespace-only inputs to null after they are trimmed', function () {
        Middleware::destroy();

        $kirby = App(request: [
            'body' => [
                'spaces' => '   ',
            ],
        ]);

        $request = new Request([
            'method' => 'GET',
            'body' => $kirby->request()->body(),
        ]);

        (new Middleware)->handle($request);

        expect(Request::instance()->body()->data())
            ->toBe(['spaces' => null]);
    });
});
