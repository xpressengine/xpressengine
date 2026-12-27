<?php

/**
 * Class FontFamily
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
 * Class FontFamily
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class FontFamily implements Stringable
{
    private function __construct(
        private string $value,
    ) {
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromMixed(mixed $fontFamily): ?self
    {
        $normalizedFontFamilies = [];

        foreach (self::fontFamilies($fontFamily) as $fontFamilyName) {
            $normalizedFontFamily = self::normalizeFontFamily(
                $fontFamilyName,
            );

            if ($normalizedFontFamily !== null) {
                $normalizedFontFamilies[] = $normalizedFontFamily;
            }
        }

        if ($normalizedFontFamilies === []) {
            return null;
        }

        return new self(
            implode(', ', $normalizedFontFamilies),
        );
    }

    private static function fontFamilies(mixed $fontFamily): array
    {
        if (is_array($fontFamily)) {
            return $fontFamily;
        }

        if (is_string($fontFamily)) {
            return explode(',', $fontFamily);
        }

        return [];
    }

    private static function normalizeFontFamily(mixed $fontFamily): ?string
    {
        if (! is_scalar($fontFamily)) {
            return null;
        }

        $fontFamilyName = trim((string) $fontFamily);

        if ($fontFamilyName === '') {
            return null;
        }

        $fontFamilyName = trim($fontFamilyName, characters: "\"'");

        if ($fontFamilyName === '') {
            return null;
        }

        if (preg_match('/^[\pL\pN _-]+$/uD', $fontFamilyName) !== 1) {
            return null;
        }

        if (preg_match('/^[a-z0-9_-]+$/iD', $fontFamilyName) === 1) {
            return $fontFamilyName;
        }

        return '"'.str_replace('"', '', $fontFamilyName).'"';
    }
}
