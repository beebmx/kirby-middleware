<?php

namespace Beebmx\KirbyMiddleware\Middlewares;

use Kirby\Cms\App;
use Kirby\Toolkit\A;

class ConvertEmptyStringsToNull extends TransformsRequest
{
    protected array $except = [];

    protected static array $neverConvert = [];

    protected function transform($key, $value): mixed
    {
        $except = array_merge($this->exceptInputs(), static::$neverConvert);

        if (in_array($key, $except, true)) {
            return $value;
        }

        return $value === '' ? null : $value;
    }

    protected function exceptInputs(): array
    {
        $exceptions = array_change_key_case(App::instance()->option('beebmx.middleware.exceptions', []));

        return array_key_exists('empty', $exceptions)
            ? $exceptions['empty']
            : $this->except;
    }

    public static function except($attributes): void
    {
        static::$neverConvert = array_values(array_unique(
            array_merge(static::$neverConvert, A::wrap($attributes))
        ));
    }
}
