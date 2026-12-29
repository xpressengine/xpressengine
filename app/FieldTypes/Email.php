<?php

/**
 * Class Email
 *
 * @category    FieldTypes
 * @package     App\FieldTypes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\FieldTypes;

use Illuminate\Support\Facades\View;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\ColumnDataType;
use Xpressengine\DynamicField\ColumnEntity;

/**
 * Class Email
 *
 * @category    FieldTypes
 * @package     App\FieldTypes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Email extends AbstractType
{
    protected static $id = 'fieldType/xpressengine@Email';

    protected $rules = ['email' => 'email'];

    /**
     * get field type name
     *
     * @return string
     */
    public function name()
    {
        return 'Email - 이메일 주소';
    }

    /**
     * get field type description
     *
     * @return string
     */
    public function description()
    {
        return '이메일을 등록합니다.';
    }

    /**
     * return columns
     *
     * @return ColumnEntity[]
     */
    public function getColumns()
    {
        return [
            'email' => (new ColumnEntity('email', ColumnDataType::STRING)),
        ];
    }

    /**
     * 다이나믹필스 생성할 때 타입 설정에 적용될 rule 반환
     *
     * @return array
     */
    public function getSettingsRules()
    {
        return [];
    }

    /**
     * Dynamic Field 설정 페이지에서 각 fieldType 에 필요한 설정 등록 페이지 반환
     * return html tag string
     *
     * @param ConfigEntity|null $config config entity
     *
     * @return string
     */
    public function getSettingsView(?ConfigEntity $config = null)
    {
        return View::make('dynamicField/email/createType', ['config' => $config])->render();
    }
}
