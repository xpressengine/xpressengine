<?php

/**
 * Class SpotlightImporterException
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Exceptions;

/**
 * Class SpotlightImporterException
 *
 * Spotlight importer 입력 검증 실패를 표현한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightImporterException extends SpotlightException
{
    /**
     * importer 입력값이 기대 도메인 타입/조건을 만족하지 않을 때 사용한다.
     */
    public static function invalidInput(string $expected): self
    {
        return self::withMessage(sprintf('Invalid importer input. Expected %s.', $expected));
    }

    /**
     * SettingsMenu id가 비어 있거나 문자열이 아닐 때 사용한다.
     */
    public static function invalidSettingsMenuId(): self
    {
        return self::withMessage('Settings menu id must be a non-empty string.');
    }

    /**
     * SettingsMenu link가 비어 있거나 문자열이 아닐 때 사용한다.
     */
    public static function invalidSettingsMenuLink(): self
    {
        return self::withMessage('Settings menu link must be a non-empty string.');
    }
}
