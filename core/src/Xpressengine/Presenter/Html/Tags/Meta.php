<?php

/**
 * Class Meta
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

use Spatie\Html\Elements\Element;
use Xpressengine\Presenter\Html\Tags\Concerns\AttributeTrait;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;

/**
 * Class Meta
 *
 * HTML <meta> 태그를 전역(static) 상태로 관리하고,
 * 최종적으로 HTML 문자열로 렌더링하는 Presenter 레이어 클래스.
 *
 * 이 클래스는 "meta 태그 선언자"와 "meta 태그 렌더러"의 역할을 분리한다.
 *
 * - 개별 Meta 인스턴스:
 *   하나의 <meta> 태그 정의를 담당 (속성 구성, alias 식별)
 *
 * - static 저장소:
 *   요청 생명주기 동안 누적된 meta 태그 정의를 관리하고
 *   output() 시점에 HTML 문자열로 일괄 렌더링
 *
 * 주요 책임:
 * - meta 태그 속성 정의 (name, property, content 등)
 * - meta 태그 등록(load) / 비활성화(unload)
 * - HTML <meta> 태그 렌더링(output)
 *
 * NOTE:
 * - 이 클래스는 CSSFile, JSFile 과 동일한 static 누적 패턴을 따른다.
 * - static 상태는 요청 단위로 사용되며, 영속 저장소 역할은 하지 않는다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Meta
{
    use AttributeTrait;
    use EmptyStringTrait;

    /**
     * 등록된 meta 태그 목록.
     *
     * key   : alias (meta 태그 식별자)
     * value : meta 태그 attribute 목록
     *
     * alias는 "논리적 식별자"이며,
     * 동일 alias로 load 시 기존 meta 정의를 덮어쓴다.
     *
     * @var array<string, array<string, string>>
     */
    private static array $tags = [];

    /**
     * unload 처리된 meta tag alias 목록.
     *
     * 이 배열에 포함된 alias는 output() 시 렌더링 대상에서 제외된다.
     *
     * 즉, meta 태그를 실제로 삭제하지 않고
     * "출력 비활성화" 상태로 관리한다.
     *
     * @var string[]
     */
    private static array $unloaded = [];

    /**
     * alias 자동 생성을 위한 내부 시퀀스 값.
     *
     * alias를 명시하지 않은 Meta 인스턴스 생성 시
     * 충돌 없는 고유 식별자를 보장하기 위해 사용된다.
     */
    private static int $aliasSeq = 1;

    /**
     * 현재 Meta 인스턴스가 static 저장소에
     * load 되었는지 여부.
     *
     * 중복 load 방지 및 상태 제어에 사용된다.
     */
    private bool $loaded = false;

    /**
     * meta 태그의 식별자(alias).
     *
     * - 동일 alias → meta 태그 덮어쓰기
     * - 다른 alias → 별도 meta 태그로 공존
     */
    private string $alias;

    /**
     * Meta 인스턴스를 생성한다.
     *
     * alias를 명시하지 않으면 내부 시퀀스를 통해
     * 자동으로 고유 alias를 생성한다.
     */
    public function __construct(?string $alias = null)
    {
        $this->alias = $alias ?? (string) self::$aliasSeq++;
    }

    /**
     * 등록된 meta 태그들을 HTML 문자열로 렌더링한다.
     *
     * unload 처리된 alias는 출력 대상에서 제외되며,
     * 최종적으로 <meta ...> 형태의 문자열을 반환한다.
     */
    public static function output(): string
    {
        $output = '';

        foreach (self::$tags as $alias => $attributes) {
            if (in_array($alias, self::$unloaded, strict: true)) {
                continue;
            }

            $output .= Element::withTag('meta')
                ->attributes($attributes)
                ->render()
                ->toHtml().PHP_EOL;
        }

        return $output;
    }

    /**
     * static 상태를 초기화한다.
     *
     * NOTE:
     * - 주로 애플리케이션 부트스트랩 단계에서 호출된다.
     * - 요청 시작 시점의 초기 상태를 보장하기 위한 메소드이다.
     *
     * @param array<string, array<string, string>> $tags 초기 meta 태그 목록
     *
     * @phpstan-param array<string, array<string, string>> $tags
     */
    public static function init(array $tags = []): void
    {
        self::$tags = $tags;
        self::$unloaded = [];
        self::$aliasSeq = 1;
    }

    /**
     * meta 태그의 name 속성을 설정한다.
     */
    public function name(string $value): self
    {
        $this->attr('name', $value);

        return $this;
    }

    /**
     * meta 태그의 property 속성을 설정한다.
     * (주로 OpenGraph, Twitter Card 용도)
     */
    public function property(string $value): self
    {
        $this->attr('property', $value);

        return $this;
    }

    /**
     * meta 태그의 content 속성을 설정한다.
     */
    public function content(string $content): self
    {
        $this->attr('content', $content);

        return $this;
    }

    /**
     * meta 태그의 charset 속성을 설정한다.
     */
    public function charset(string $charset): self
    {
        $this->attr('charset', $charset);

        return $this;
    }

    /**
     * meta 태그의 http-equiv 속성을 설정한다.
     */
    public function httpEquiv(string $httpEquiv): self
    {
        $this->attr('http-equiv', $httpEquiv);

        return $this;
    }

    /**
     * 현재 meta 정의를 전역 meta 목록에 등록한다.
     *
     * - 이미 load 된 경우 재등록하지 않는다.
     * - attribute 가 비어있는 경우 등록하지 않는다.
     */
    public function load(): self
    {
        if ($this->loaded || $this->attributes === []) {
            return $this;
        }

        self::$tags[$this->alias] = $this->attributes;

        // unload 상태였던 경우 다시 활성화
        self::$unloaded = array_diff(
            self::$unloaded,
            [$this->alias],
        );

        $this->loaded = true;

        return $this;
    }

    /**
     * 현재 meta 태그를 unload 처리한다.
     *
     * meta 정의 자체를 삭제하지 않고,
     * output 시 렌더링 대상에서만 제외한다.
     */
    public function unload(): void
    {
        self::$unloaded[] = $this->alias;
    }
}
