<?php

/**
 * Class SkinNotFoundException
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
 * Class SkinNotFoundException
 *
 * 요청한 식별자에 해당하는 Skin 구현체를 찾지 못했음을 나타낸다.
 *
 * [사용 시점]
 * - target에 매핑된 Skin id가 없거나 등록 정보가 유효하지 않을 때 사용한다.
 * - 조회 실패를 별도 예외로 분리해 fallback 또는 오류 응답 흐름을 선택하게 한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinNotFoundException extends SkinException
{
    /**
     * @var string Skin 조회 실패 기본 메시지
     */
    protected $message = 'Skin not found.';
}
