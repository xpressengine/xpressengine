<?php

/**
 * Class IDAlreadyExistsException
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Exceptions;

/**
 * Class IDAlreadyExistsException
 *
 * WidgetBox 생성 경계에서 site scope 내 id 중복을 나타낸다.
 *
 * 같은 site_key 안에서는 WidgetBox id가 저장 식별자로 쓰이므로,
 * 생성 전에 충돌을 차단해 이후 권한/이력 연결이 다른 WidgetBox와 섞이지 않게 한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class IDAlreadyExistsException extends WidgetException
{
    /**
     * 중복 id 생성 요청에 대한 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'ID already exists.';
}
