<?php

/**
 * Enum LocaleSource
 *
 * @category    Http
 * @package     Xpressengine\Http\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Http\Enums;

use Xpressengine\Http\Providers\HttpServiceProvider;

/**
 * Enum LocaleSource
 *
 * XE 코어가 지원하는 locale 결정 방식을 정의한다.
 *
 * - `xe.lang.locale_type` 설정이 허용하는 고정 집합을 코드로 명시한다.
 * - 문자열 설정값을 코어가 이해할 수 있는 정규화된 방식 값으로 변환한다.
 * - locale 결정 알고리즘 자체는 담지 않고, 분기 기준 값만 표현한다.
 *
 * @see HttpServiceProvider
 *
 * @category    Http
 * @package     Xpressengine\Http\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum LocaleSource: string
{
    /**
     * URL 첫 세그먼트에서 locale을 결정한다.
     */
    case Route = 'route';

    /**
     * 현재 요청 host에 매핑된 locale을 사용한다.
     */
    case Domain = 'domain';

    /**
     * query parameter와 cookie를 순서대로 조회해 locale을 결정한다.
     */
    case Input = 'input';

    /**
     * 설정값을 코어가 지원하는 locale 결정 방식으로 정규화한다.
     *
     * 알 수 없는 값이나 누락된 설정은 가장 보수적인 기본 동작인 `Input` 방식으로 되돌린다.
     */
    public static function fromConfig(mixed $value): self
    {
        return match ($value) {
            self::Route->value => self::Route,
            self::Domain->value => self::Domain,
            default => self::Input,
        };
    }
}
