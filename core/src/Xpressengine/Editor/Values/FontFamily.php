<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\Editor\Values;

final class FontFamily implements \Stringable
{
    private function __construct(private string $value)
    {
    }

    public static function fromMixed(mixed $value): ?self
    {
        $candidates = is_array($value) ? $value : (is_string($value) ? explode(',', $value) : []);
        $families = [];
        foreach ($candidates as $candidate) {
            if (!is_scalar($candidate)) {
                continue;
            }
            $name = trim(trim((string) $candidate), "\"'");
            if ($name === '' || preg_match('/^[\pL\pN _-]+$/uD', $name) !== 1) {
                continue;
            }
            $families[] = preg_match('/^[a-z0-9_-]+$/iD', $name) === 1 ? $name : '"'.$name.'"';
        }

        return $families === [] ? null : new self(implode(', ', $families));
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
