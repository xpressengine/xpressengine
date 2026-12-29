<?php

/**
 * Class InvalidSkinClassException
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Exceptions;

/**
 * Class InvalidSkinClassException
 *
 * 등록 대상 클래스가 Skin 계약을 만족하지 않을 때 사용한다.
 *
 * [사용 시점]
 * - Skin 등록/초기화 시점에 계약 검증이 실패하면 발생한다.
 * - 계약 위반 원인을 메시지 템플릿으로 명확히 전달한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidSkinClassException extends SkinException
{
    /**
     * @var string 계약 위반 상세를 치환해 전달하는 메시지 템플릿
     */
    protected $message = 'Invalid skin class. Expected ":expected", got ":actual".';
}
