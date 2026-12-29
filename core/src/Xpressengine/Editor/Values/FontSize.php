<?php

/**
 * Class FontSize
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Values;

use Stringable;

/**
 * Class FontSize
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class FontSize implements Stringable
{
    private const string LENGTH_PATTERN = '/^(?:0|\d+(?:\.\d+)?(?:px|em|rem|pt|pc|in|cm|mm|q|vh|vw|vmin|vmax|ch|ex|%))$/i';

    private const string KEYWORD_PATTERN = '/^(?:xx-small|x-small|small|medium|large|x-large|xx-large|smaller|larger|inherit|initial|unset|revert)$/i';

    private function __construct(
        private string $value,
    ) {
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromMixed(mixed $fontSize): ?self
    {
        if (! is_scalar($fontSize)) {
            return null;
        }

        $normalizedFontSize = trim(
            (string) $fontSize,
        );

        if ($normalizedFontSize === '') {
            return null;
        }

        if (preg_match(self::LENGTH_PATTERN, $normalizedFontSize) === 1) {
            return new self($normalizedFontSize);
        }

        if (preg_match(self::KEYWORD_PATTERN, $normalizedFontSize) === 1) {
            return new self($normalizedFontSize);
        }

        return null;
    }
}
