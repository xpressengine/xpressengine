<?php

/**
 * Class BodyClass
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
 * Class BodyClass
 *
 * HTML <body> 태그의 class 속성을 전역(static) 상태로 관리하고,
 * 최종적으로 공백으로 구분된 class 문자열을 출력하는 Presenter 레이어 클래스.
 *
 * 주요 책임:
 * - body class 등록(load) / 제거(unload)
 * - 중복 class 방지
 * - body class 문자열 렌더링(output)
 *
 * 설계 특징:
 * - static 상태를 사용하여 요청 생명주기 동안 class 를 누적한다.
 * - 개별 인스턴스는 "하나의 body class 선언"을 의미한다.
 * - 생성 시 즉시 load 되어 선언적 사용이 가능하다.
 *
 * NOTE:
 * - 실제 <body> 태그를 생성하지 않는다.
 * - 출력 결과는 class 속성에 그대로 사용된다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BodyClass
{
    use EmptyStringTrait;

    /**
     * 현재 요청에 적용될 body class 목록.
     *
     * 중복 class 는 허용되지 않는다.
     *
     * @var string[]
     */
    private static array $classes = [];

    /**
     * 현재 BodyClass 인스턴스가
     * static class 목록에 load 되었는지 여부.
     */
    private bool $loaded = false;

    /**
     * BodyClass 인스턴스를 생성하고
     * 즉시 해당 class 를 body class 목록에 등록한다.
     *
     * 생성 직후부터 `output()` 결과에 반영되므로,
     * 동적으로 class 를 구성할 때 즉시 반영이 필요할 때 유용하다.
     */
    public function __construct(
        private readonly string $class,
    ) {
        $this->load();
    }

    /**
     * 등록된 body class 목록을
     * 공백으로 구분된 문자열로 반환한다.
     *
     * <body class="..."> 에 그대로 사용된다.
     *
     * 중복 class 는 load() 단계에서 이미 제거되어 있다.
     */
    public static function output(): string
    {
        return implode(' ', self::$classes);
    }

    /**
     * static body class 상태를 초기화한다.
     *
     * NOTE:
     * - 주로 애플리케이션 부트스트랩 단계에서 호출된다.
     *
     * @param string[] $classes
     */
    public static function init(array $classes = []): void
    {
        self::$classes = $classes;
    }

    /**
     * 현재 body class 를 unload 처리한다.
     *
     * static class 목록에서 제거되며,
     * 이후 output 결과에 포함되지 않는다.
     */
    public function unload(): self
    {
        self::$classes = array_values(
            array_diff(self::$classes, [$this->class]),
        );

        $this->loaded = false;

        return $this;
    }

    /**
     * 현재 body class 를 load 처리한다.
     *
     * 이미 등록된 경우 중복 추가되지 않는다.
     */
    public function load(): self
    {
        if ($this->loaded) {
            return $this;
        }

        if (! in_array($this->class, self::$classes, strict: true)) {
            self::$classes[] = $this->class;
        }

        $this->loaded = true;

        return $this;
    }
}
