<?php

/**
 * Class FormTime
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 *  @noinspection PhpUnused
 */

namespace App\UIObjects\Form;

/**
 * Class FormTime
 *
 * 시간 입력 전용 FormDatetime 래퍼다.
 *
 * - FormDatetime 공통 포맷 메타를 유지하고 type을 time으로 고정한다.
 * - HTML input type을 time으로 고정한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormTime extends FormDatetime
{
    protected static string $id = 'uiobject/xpressengine@formTime';

    /**
     * 시간 입력 기본 포맷이다.
     */
    protected string $dateFormat = 'H:i:s';

    public function __construct(array $args = [])
    {
        $args['type'] = 'time';
        parent::__construct($args);
    }
}
