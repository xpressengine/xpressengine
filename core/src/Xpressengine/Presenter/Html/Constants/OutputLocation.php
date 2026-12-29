<?php

/**
 * Class OutputLocation
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Constants
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Constants;

/**
 * Class OutputLocation
 *
 * HTML presenter asset이 렌더링될 표준 출력 위치 값을 정의한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Constants
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class OutputLocation
{
    /**
     * head 영역 식별자.
     */
    public const string AREA_HEAD = 'head';

    /**
     * body 영역 식별자.
     */
    public const string AREA_BODY = 'body';

    /**
     * 비동기 응답 payload에 포함할 asset 영역 식별자.
     */
    public const string AREA_ASYNC = 'async';

    /**
     * 영역 뒤쪽에 asset을 추가하는 위치 식별자.
     */
    public const string POSITION_APPEND = 'append';

    /**
     * 영역 앞쪽에 asset을 추가하는 위치 식별자.
     */
    public const string POSITION_PREPEND = 'prepend';

    /**
     * location segment 구분자.
     */
    public const string SEPARATOR = '.';

    /**
     * head 영역 뒤쪽에 출력한다.
     */
    public const string HEAD_APPEND = 'head.append';

    /**
     * head 영역 앞쪽에 출력한다.
     */
    public const string HEAD_PREPEND = 'head.prepend';

    /**
     * body 영역 뒤쪽에 출력한다.
     */
    public const string BODY_APPEND = 'body.append';

    /**
     * body 영역 앞쪽에 출력한다.
     */
    public const string BODY_PREPEND = 'body.prepend';

    /**
     * 비동기 응답의 append asset 목록에 포함한다.
     */
    public const string ASYNC_APPEND = 'async.append';

    /**
     * 영역과 위치 segment를 presenter location 문자열로 조립한다.
     */
    public static function compose(string $area, string $position): string
    {
        return $area.self::SEPARATOR.$position;
    }
}
