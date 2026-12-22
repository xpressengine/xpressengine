<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\Interception\Debug;

use Error;
use Exception;
use ReflectionProperty;
use Throwable;

final class ProxyTraceFilter
{
    public function filter(Throwable $exception): Throwable
    {
        $trace = $exception->getTrace();
        $filtered = array_values(array_filter($trace, static function (array $frame): bool {
            $class = (string) ($frame['class'] ?? '');
            $file = str_replace('\\', '/', (string) ($frame['file'] ?? ''));

            return !str_starts_with($class, 'Proxy_')
                && !str_starts_with($class, 'Xpressengine\\Interception\\')
                && !str_contains($file, '/app/interception/Proxy_');
        }));
        if (count($trace) !== count($filtered)) {
            (new ReflectionProperty($exception instanceof Error ? Error::class : Exception::class, 'trace'))
                ->setValue($exception, $filtered);
        }
        if ($exception->getPrevious() !== null) {
            $this->filter($exception->getPrevious());
        }

        return $exception;
    }
}
