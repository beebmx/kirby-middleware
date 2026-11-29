<?php

namespace Beebmx\KirbyMiddleware\Middlewares;

use Beebmx\KirbyMiddleware\Request;
use Closure;

abstract class TransformsRequest
{
    public function handle(Request $request, Closure $next)
    {
        return $next($this->clean($request));
    }

    protected function clean(Request $request): Request
    {
        return $this->cleanBody(
            $this->cleanQuery($request)
        );
    }

    protected function cleanBody(Request $request): Request
    {
        $request->replaceBody(
            $this->cleanArray($request->body()->data())
        );

        return $request;
    }

    protected function cleanQuery(Request $request): Request
    {
        $request->replaceQuery(
            $this->cleanArray($request->query()->data())
        );

        return $request;
    }

    protected function cleanArray(array $data, $keyPrefix = ''): array
    {
        foreach ($data as $key => $value) {
            $data[$key] = $this->cleanValue($keyPrefix.$key, $value);
        }

        return $data;
    }

    protected function cleanValue($key, $value)
    {
        if (is_array($value)) {
            return $this->cleanArray($value, $key.'.');
        }

        return $this->transform($key, $value);
    }

    abstract protected function transform($key, $value): mixed;
}
