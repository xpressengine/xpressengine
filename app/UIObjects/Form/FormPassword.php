<?php

/**
 * Class FormPassword
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\UIObjects\Form;

/**
 * Class FormPassword
 *
 * 비밀번호 입력 전용 FormText 래퍼다.
 *
 * - FormText의 렌더링/label/description/속성 처리 로직을 재사용한다.
 * - 생성자에서 type을 password로 고정하고 상위 렌더링을 그대로 위임한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormPassword extends FormText
{
    /**
     * The component id
     */
    protected static string $id = 'uiobject/xpressengine@formPassword';

    /**
     * 원본 인자를 저장하고 password 타입으로 강제해 상위 렌더링을 위임한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        $args['type'] = 'password';

        parent::__construct($args);
    }
}
