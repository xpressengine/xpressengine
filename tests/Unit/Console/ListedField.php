<?php

/**
 * Class ListedField
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\UIObjects\Form\FormText;

/**
 * Class ListedField
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ListedField extends FormText
{
    protected static string $id = 'FieldType/fixture@text';

    public static function getComponentInfo($key = null)
    {
        $info = [
            'name' => 'Text field',
            'description' => 'Fixture field',
        ];

        return $key === null ? $info : ($info[$key] ?? null);
    }
}
