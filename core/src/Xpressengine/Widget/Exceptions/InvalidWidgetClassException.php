<?php

/**
 * Class InvalidWidgetClassException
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

use Throwable;

/**
 * Class InvalidWidgetClassException
 *
 * WidgetFactory 경계에서 Widget 계약을 만족하지 않는 class 입력을 나타낸다.
 *
 * registry 문자열이나 container 반환 객체가 기대 타입을 벗어났을 때
 * 기대 계약(`expected`)과 실제 class(`actual`)를 함께 전달해 등록 오류를 추적할 수 있게 한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidWidgetClassException extends WidgetException
{
    /**
     * 실제 class 후보가 전달되지 않았을 때 오류 메시지에 사용할 placeholder 값이다.
     */
    private const string UNKNOWN_ACTUAL_CLASS = 'unknown';

    /**
     * contract mismatch 상황을 메시지 치환 값과 함께 노출하는 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'Invalid widget class. Expected ":expected", got ":actual".';

    /**
     * 문자열 expected 입력은 메시지 context 배열로 변환해 상위 예외에 전달한다.
     *
     * @param array<string, mixed>|string $expected
     */
    public function __construct(
        array|string $expected,
        ?string $actual = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        $args = is_array($expected) ? $expected : [
            'expected' => $expected,
            'actual' => $actual ?? self::UNKNOWN_ACTUAL_CLASS,
        ];

        parent::__construct($args, $code, $previous);
    }
}
