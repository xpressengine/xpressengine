<?php

/**
 * Class FormInputHidden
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
 * Class FormInputHidden
 *
 * hidden input 전용 FormText 래퍼다.
 *
 * - FormText의 렌더링/속성 처리 로직을 재사용한다.
 * - input type을 hidden으로 고정해 상위 렌더링을 위임한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormInputHidden extends FormText
{
    /**
     * The component id
     *
     * @var string
     */
    protected static string $id = 'uiobject/xpressengine@formInputHidden';

    /**
     * 원본 인자를 저장하고 hidden 타입으로 강제해 상위 렌더링을 위임한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        $args['type'] = 'hidden';

        parent::__construct($args);
    }
}
