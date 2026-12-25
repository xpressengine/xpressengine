<?php

/**
 * Class Title
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags;

use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;

/**
 * Class Title
 *
 * HTML <title> 태그에 출력될 문자열을 관리하는 클래스.
 *
 * - 요청 생명주기 동안 단 하나의 title 값을 유지한다.
 * - 전역(static) 상태로 관리되며, 인스턴스 생성은 필요하지 않다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Title
{
    use EmptyStringTrait;

    /**
     * 현재 설정된 title 문자열.
     */
    private static string $title = '';

    /**
     * title 값을 설정하는 생성자.
     *
     * static API 대신 간단한 설정 문법을 제공하기 위한 용도이다.
     */
    public function __construct(string $title)
    {
        self::$title = $title;
    }

    /**
     * 현재 설정된 title 원문을 반환한다.
     *
     * HTML escape는 최종 출력 지점(Blade)에서 담당한다.
     */
    public static function output(): string
    {
        return self::$title;
    }

    /**
     * title 값을 초기화한다.
     *
     * NOTE:
     * 주로 애플리케이션 부트스트랩 단계에서 호출되며,
     * 이전 요청 또는 이전 처리 단계의 값을 덮어쓴다.
     */
    public static function init(string $title = ''): void
    {
        self::$title = $title;
    }

    /**
     * title 값을 설정한다.
     *
     * init() 과 동일한 동작을 수행하지만,
     * 의미적으로 "title 설정" 의도를 명확히 하기 위해 분리한다.
     */
    public static function set(string $title): void
    {
        self::$title = $title;
    }
}
