<?php

/**
 * Class InvalidEditorToolClassException
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Exceptions;

/**
 * Class InvalidEditorToolClassException
 *
 * EditorTool component 계약을 만족하지 않는 class가 생성 경계로 들어왔을 때 발생한다.
 *
 * - 등록소에서 읽은 component class가 AbstractTool을 상속하는지 검증한 결과를 표현한다.
 * - `expected`와 `actual` placeholder로 기대 계약과 실제 class 이름을 함께 전달한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidEditorToolClassException extends EditorException
{
    /**
     * `expected`와 `actual` placeholder로 Tool class의 계약 불일치를 설명한다.
     */
    protected $message = 'Editor tool class must extend ":expected". Given ":actual".';
}
