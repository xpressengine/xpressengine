<?php

/**
 * Class ArrayImporter
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Importers;

use Xpressengine\Spotlight\Exceptions\SpotlightImporterException;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class ArrayImporter
 *
 * 단순 배열 payload를 Spotlight 항목으로 변환한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ArrayImporter extends AbstractImporter
{
    /**
     * Importer 식별자.
     */
    public const string KEY = 'array';

    /**
     * 원시 배열 payload를 단일 Spotlight 항목으로 정규화한다.
     *
     * @throws SpotlightImporterException 배열 입력이 아닐 때
     */
    protected function importItems(mixed $value): SpotlightEntity
    {
        if (! is_array($value)) {
            throw SpotlightImporterException::invalidInput(expected: 'array payload');
        }

        return SpotlightEntity::make($value);
    }

    /**
     * 단순 배열 payload를 Spotlight 항목 입력으로 허용한다.
     */
    protected function supportsValue(mixed $value): bool
    {
        return is_array($value);
    }
}
