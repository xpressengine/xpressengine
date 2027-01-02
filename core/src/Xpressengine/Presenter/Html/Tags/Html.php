<?php

/**
 * Class Html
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

use Closure;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Arr;
use Xpressengine\Presenter\Html\Constants\OutputLocation;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\LocatableTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\SortTrait;

/**
 * Class Html
 *
 * 임의의 HTML 조각을 location(head.append, body.prepend 등) 단위로 관리하고
 * 지정된 위치에 HTML 문자열로 렌더링하는 Presenter 클래스.
 *
 * 주요 책임:
 * - HTML 조각 등록(load) / 제거(unload)
 * - location 기준 정렬
 * - callable / Renderable / string 콘텐츠 렌더링
 *
 * NOTE:
 * - 이 클래스는 요청 생명주기 동안 static 상태를 사용한다.
 * - 개별 인스턴스는 "하나의 HTML 블록 선언"을 의미한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Html
{
    use EmptyStringTrait;
    use LocatableTrait;
    use SortTrait;

    /**
     * location 별 HTML 객체 목록.
     *
     * 구조:
     * [
     *   'body' => [
     *     'append' => [
     *       'alias' => Html instance
     *     ]
     *   ]
     * ]
     *
     * @var array<string, array<string, array<string, Html>>>
     */
    private static array $htmlList = [];

    /**
     * unload 처리된 alias 목록.
     *
     * output 시 해당 alias는 제외된다.
     *
     * @var string[]
     */
    private static array $unloaded = [];

    /**
     * alias 자동 생성을 위한 시퀀스 값.
     */
    private static int $aliasSeq = 1;

    /**
     * HTML 블록 식별자(alias).
     */
    private string $alias;

    /**
     * HTML 콘텐츠.
     *
     * - string
     * - \Closure(): string
     * - Renderable
     */
    private string|Closure|Renderable|null $content = null;

    /**
     * Html 인스턴스를 생성한다.
     *
     * alias 를 지정하지 않으면 내부 시퀀스를 통해 자동 생성된다.
     */
    public function __construct(?string $alias = null)
    {
        $this->alias = $alias ?? (string) self::$aliasSeq++;
    }

    /**
     * 주어진 location 에 등록된 HTML 블록들을 디버깅용 주석과 함께 렌더링한다.
     *
     * @param string $location 출력 위치 (예: body.append)
     */
    public static function output(string $location): string
    {
        $output = '';
        /** @var array<string, Html>|null $list */
        $list = Arr::get(self::$htmlList, $location);

        if (blank($list)) {
            return $output;
        }

        $aliases = array_diff(
            self::getSorted($location),
            self::$unloaded,
        );

        foreach ($aliases as $alias) {
            if (! isset($list[$alias])) {
                continue;
            }

            $html = $list[$alias];

            $output .= $html->render();
        }

        return $output;
    }

    /**
     * static 상태 초기화.
     *
     * @param array<string, array<string, array<string, Html>>> $htmlList
     *
     * @phpstan-param array<string, array<string, array<string, Html>>> $htmlList
     */
    public static function init(array $htmlList = []): void
    {
        self::$htmlList = $htmlList;
        self::$unloaded = [];
        self::$aliasSeq = 1;
        self::$sorted = [];
    }

    /**
     * HTML 콘텐츠를 설정한다.
     */
    public function content(string|callable|Renderable $content): self
    {
        if (! is_string($content) && ! $content instanceof Closure && ! $content instanceof Renderable) {
            $content = Closure::fromCallable($content);
        }

        $this->content = $content;

        return $this;
    }

    /**
     * 현재 HTML 블록을 location 에 등록한다.
     */
    public function load(): self
    {
        $location = $this->getLocations()[0];

        self::$htmlList = Arr::add(
            self::$htmlList,
            $location,
            [],
        );

        [$element, $position] = explode(
            separator: OutputLocation::SEPARATOR,
            string: $location,
        );

        self::$htmlList[$element][$position][$this->alias] = $this;

        $this->sort(
            items: $this->alias,
            group: $location,
        );

        return $this;
    }

    /**
     * 현재 HTML 블록을 unload 처리한다.
     *
     * @noinspection PhpUnused
     */
    public function unload(): void
    {
        self::$unloaded = array_unique(
            [...self::$unloaded, $this->alias],
        );
    }

    /**
     * HTML 콘텐츠를 문자열로 렌더링한다.
     *
     * - Closure: 실행 결과를 출력
     * - Renderable: render() 결과 출력
     * - string: 그대로 출력
     */
    public function render(): string
    {
        if ($this->content instanceof Closure) {
            return ($this->content)().PHP_EOL;
        }

        if ($this->content instanceof Renderable) {
            return $this->content->render().PHP_EOL;
        }

        return $this->content.PHP_EOL;
    }

    /**
     * SortTrait 에서 사용하는 key resolver.
     *
     * HTML 태그는 alias 기반으로 정렬되므로
     * 외부 입력을 그대로 key 로 사용한다.
     */
    protected function resolveKey(string $key): string
    {
        return $key;
    }

    /**
     * 기본 HTML 출력 location.
     *
     * 별도 위치 지정 없이 load() 가 호출되면
     * body.append 에 등록된다.
     *
     * @return string[]
     *
     * @noinspection PhpUnused
     */
    protected function defaultLocations(): array
    {
        return [
            OutputLocation::BODY_APPEND,
        ];
    }
}
