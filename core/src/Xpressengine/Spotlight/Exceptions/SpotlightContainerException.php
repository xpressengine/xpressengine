<?php

/**
 * Class SpotlightContainerException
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
 * Class SpotlightContainerException
 *
 * SpotlightContainer 입력/구성 위반 상황을 표현한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightContainerException extends SpotlightException
{
    /**
     * importer 정규화 결과가 SpotlightEntity 계약을 만족하지 않을 때 사용한다.
     */
    public static function invalidEntity(): self
    {
        return self::withMessage('This is not a spotlight item.');
    }

    /**
     * 명시한 importer 키가 등록되지 않았을 때 사용한다.
     */
    public static function missingImporter(string $importerKey): self
    {
        return self::withMessage(sprintf('Importer [%s] is not registered.', $importerKey));
    }
}
