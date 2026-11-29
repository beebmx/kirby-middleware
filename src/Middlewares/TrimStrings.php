<?php

namespace Beebmx\KirbyMiddleware\Middlewares;

use Kirby\Cms\App;
use Kirby\Toolkit\A;
use Kirby\Toolkit\Str;

class TrimStrings extends TransformsRequest
{
    protected array $except = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    protected static array $neverTrim = [];

    protected function transform($key, $value): mixed
    {
        $except = array_merge($this->exceptInputs(), static::$neverTrim);

        if ($this->shouldSkip($key, $except) || ! is_string($value)) {
            return $value;
        }

        return Str::trim($value);
    }

    protected function exceptInputs(): array
    {
        $exceptions = array_change_key_case(App::instance()->option('beebmx.middleware.exceptions', []));

        return array_key_exists('trim', $exceptions)
            ? $exceptions['trim']
            : $this->except;
    }

    protected function shouldSkip($key, $except): bool
    {
        return in_array($key, $except, true);
    }

    public static function except($attributes): void
    {
        static::$neverTrim = array_values(array_unique(
            array_merge(static::$neverTrim, A::wrap($attributes))
        ));
    }
}
