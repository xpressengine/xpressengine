<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\UIObject\Blade;

class UIObjectAttributeBag
{
    public function __construct(private array $attributes = [])
    {
    }

    public function toArguments($slot = null): array
    {
        $arguments = [];
        foreach ($this->attributes as $key => $value) {
            if ($value === false || $value === null) {
                continue;
            }
            $arguments[$key] = $value === true ? $key : ($value instanceof \Stringable ? (string) $value : $value);
        }
        $content = trim((string) $slot);
        if ($content !== '') {
            $arguments['slot'] ??= $content;
            $arguments['content'] ??= $content;
        }

        return $arguments;
    }
}
