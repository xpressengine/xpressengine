<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\Editor\Values;

final class FontSize implements \Stringable
{
    private function __construct(private string $value)
    {
    }

    public static function fromMixed(mixed $value): ?self
    {
        if (!is_scalar($value)) {
            return null;
        }
        $value = trim((string) $value);
        if (preg_match('/^(?:0|\d+(?:\.\d+)?(?:px|em|rem|pt|pc|in|cm|mm|q|vh|vw|vmin|vmax|ch|ex|%)|xx-small|x-small|small|medium|large|x-large|xx-large|smaller|larger|inherit|initial|unset|revert)$/iD', $value) !== 1) {
            return null;
        }

        return new self($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
