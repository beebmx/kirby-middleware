<?php

use Beebmx\KirbyMiddleware\Exception\PostTooLargeException;
use Beebmx\KirbyMiddleware\Middleware;
use Beebmx\KirbyMiddleware\Middlewares\ValidatePostSize;
use Beebmx\KirbyMiddleware\Request;

function limitedPostSize(int $bytes): ValidatePostSize
{
    return new class($bytes) extends ValidatePostSize
    {
        public function __construct(protected int $bytes) {}

        protected function postMaxSize(): int
        {
            return $this->bytes;
        }
    };
}

describe('basic', function () {
    it('passes requests without a content length', function () {
        App();

        $request = new Request(['method' => 'POST']);

        expect(limitedPostSize(1024)->handle($request, fn (Request $request) => $request))
            ->toBe($request);
    });

    it('passes requests within the limit', function (int $length) {
        App(server: ['CONTENT_LENGTH' => (string) $length]);

        $request = new Request(['method' => 'POST']);

        expect(limitedPostSize(1024)->handle($request, fn (Request $request) => $request))
            ->toBe($request);
    })->with([0, 512, 1024]);

    it('throws when the content length exceeds the limit', function () {
        App(server: ['CONTENT_LENGTH' => '1025']);

        limitedPostSize(1024)->handle(new Request(['method' => 'POST']), fn (Request $request) => $request);
    })->throws(PostTooLargeException::class, 'The request body is larger than the server allows.');

    it('responds with a 413 status code', function () {
        App(server: ['CONTENT_LENGTH' => '1025']);

        try {
            limitedPostSize(1024)->handle(new Request(['method' => 'POST']), fn (Request $request) => $request);
        } catch (PostTooLargeException $exception) {
            expect($exception->getHttpCode())->toBe(413);

            return;
        }

        $this->fail('PostTooLargeException was not thrown.');
    });

    it('skips validation when post_max_size is unlimited', function () {
        App(server: ['CONTENT_LENGTH' => (string) PHP_INT_MAX]);

        $request = new Request(['method' => 'POST']);

        expect(limitedPostSize(0)->handle($request, fn (Request $request) => $request))
            ->toBe($request);
    });
});

describe('ini', function () {
    it('reads the limit from the post_max_size ini setting', function () {
        $max = ini_parse_quantity(ini_get('post_max_size'));

        if ($max <= 0) {
            $this->markTestSkipped('post_max_size is unlimited.');
        }

        App(server: ['CONTENT_LENGTH' => (string) ($max + 1)]);

        (new ValidatePostSize)->handle(new Request(['method' => 'POST']), fn (Request $request) => $request);
    })->throws(PostTooLargeException::class);
});

describe('global', function () {
    it('returns the exception as the middleware response', function () {
        Middleware::destroy();

        $max = ini_parse_quantity(ini_get('post_max_size'));

        if ($max <= 0) {
            $this->markTestSkipped('post_max_size is unlimited.');
        }

        App(server: ['CONTENT_LENGTH' => (string) ($max + 1)]);

        expect((new Middleware)->handle(new Request(['method' => 'POST'])))
            ->toBeInstanceOf(PostTooLargeException::class);
    });
});
