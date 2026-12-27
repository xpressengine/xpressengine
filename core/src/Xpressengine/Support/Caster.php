<?php

/**
 * Class Caster
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support;

/**
 * Class Caster
 *
 * 폼에 의해 전달받은 값은 모두 string 인데
 * 이러한 값들을 원래 타입에 맞게 형변환 해주는 역할을 함
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Caster
{
    /**
     * To cast a value
     *
     * @param mixed $value original value
     *
     * @return mixed
     */
    public static function cast($value)
    {
        if (
            is_scalar($value) === false
            || $value === ''
        ) {
            return $value;
        }

        $methods = get_class_methods(self::class);

        foreach ($methods as $method) {
            if ($method == 'cast') {
                continue;
            }

            $castVal = self::$method($value);

            if ($castVal !== null) {
                $value = $castVal;

                break;
            }
        }

        return $value;
    }

    /**
     * To boolean cast a value
     *
     * @param mixed $v original value
     *
     * @return bool|null
     */
    protected static function castBool($v)
    {
        if ($v === true || $v === 'true') {
            return true;
        } elseif ($v === false || $v === 'false') {
            return false;
        }

        return null;
    }

    /**
     * To Integer cast a value
     *
     * @param mixed $v original value
     *
     * @return int|null
     */
    protected static function castInt($v)
    {
        $c = ! preg_match('/[^0-9]/', $v) ? (int) $v : null;

        if ($c !== null && (string) $v === (string) $c) {
            return $c;
        }

        return null;
    }

    /**
     * To float cast a value
     *
     * @param mixed $v original value
     *
     * @return float|null
     */
    protected static function castFloat($v)
    {
        $c = ! preg_match('/[^0-9\.]/', $v) ? (float) $v : null;

        if ($c != null && (string) $v !== (string) $c) {
            return $v;
        }

        return $c;
    }
}
