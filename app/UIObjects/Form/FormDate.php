<?php

/**
 * Class FormDate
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
 * Class FormDate
 *
 * 날짜 입력 전용 FormDatetime 래퍼다.
 *
 * - dateFormat을 날짜 형식으로 제한해 기본 HTML date type 입력으로 위임한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormDate extends FormDatetime
{
    /**
     * UIObject 레지스트리 식별자다.
     */
    protected static string $id = 'uiobject/xpressengine@formDate';

    /**
     * 날짜 입력 기본 포맷이다.
     */
    protected string $dateFormat = 'Y-m-d';

    public function __construct(array $args = [])
    {
        $args['type'] = 'date';
        parent::__construct($args);
    }
}
