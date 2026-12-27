<?php

/**
 * Class FrontendHandler
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html;

use BadMethodCallException;
use ReflectionClass;
use ReflectionException;
use Xpressengine\Presenter\Exceptions\InvalidFrontendTagException;

/**
 * Class FrontendHandler
 *
 * HTML presenter가 출력할 frontend tag registry를 관리한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @method Tags\Title title($title) browser title을 입력한다.
 * @method Tags\Meta meta() meta tag를 추가한다.
 * @method Tags\IconFile icon($file) browser icon을 추가한다.
 * @method Tags\CSSFile css($files) css 파일을 추가한다.
 * @method Tags\JSFile js($files) js 파일을 추가한다.
 * @method Tags\BodyClass bodyClass($class) body 태그에 class를 추가한다.
 * @method Tags\Html html($alias) custom html tag를 추가한다.
 * @method Tags\Rule rule($ruleName, $rules) validation rule을 추가한다.
 * @method Tags\Translation translation($keys) javascript에서 사용할 다국어를 추가한다.
 * @method Tags\Preload preload() preload resources
 * @method Tags\JSVariable jsVariable(string $key, mixed $value) javascript 전역 변수를 추가한다.
 */
class FrontendHandler
{
    /**
     * Frontend tag registry 초기화 메서드명이다.
     */
    private const string TAG_INIT_METHOD = 'init';

    /**
     * Frontend tag registry 출력 메서드명이다.
     */
    private const string TAG_OUTPUT_METHOD = 'output';

    /**
     * FrontendHandler 동적 API 이름과 tag class의 매핑.
     *
     * @var array<string, class-string>
     */
    protected array $tags;

    /**
     * tag class별 ReflectionClass 캐시.
     *
     * @var array<class-string, ReflectionClass>
     */
    protected array $reflectionCache = [];

    /**
     * tag mapping을 등록하고 static registry를 초기화한다.
     *
     * @param array<string, class-string> $tags
     *
     * @throws InvalidFrontendTagException tag class가 registry 계약을 만족하지 않을 때 발생한다.
     */
    public function __construct(array $tags = [])
    {
        $this->tags = $tags;
        $this->resetTags();
    }

    /**
     * tag 이름의 magic method로 fluent tag 객체를 생성한다.
     *
     * @throws BadMethodCallException 등록되지 않은 tag method가 호출될 때 발생한다.
     * @throws ReflectionException tag class를 생성할 수 없을 때 발생한다.
     */
    public function __call(string $name, array $arguments): object
    {
        if (! isset($this->tags[$name])) {
            throw new BadMethodCallException(
                sprintf('Frontend tag method [%s] is not registered.', $name),
            );
        }

        $reflectionClass = $this->resolveReflectionClass(
            $this->tags[$name],
        );

        return $reflectionClass->newInstanceArgs(
            $arguments,
        );
    }

    public function resetTags(): void
    {
        foreach ($this->tags as $tag) {
            $this->initializeTag($tag);
        }
    }

    /**
     * frontend tag mapping을 추가하거나 교체한다.
     *
     * @param class-string $tagClass
     *
     * @throws InvalidFrontendTagException tag class가 registry 계약을 만족하지 않을 때 발생한다.
     */
    public function addTag(string $name, string $tagClass): void
    {
        $this->initializeTag(
            $tagClass,
        );

        $this->tags = array_merge($this->tags, [
            $name => $tagClass,
        ]);
    }

    /**
     * wrapper view의 frontend slot 출력을 tag class로 위임한다.
     */
    public function output(string $name, mixed ...$arguments): ?string
    {
        if (! isset($this->tags[$name])) {
            // 기존 wrapper의 optional slot 호출과 호환한다.
            return null;
        }

        $class = $this->tags[$name];

        return forward_static_call_array([$class, self::TAG_OUTPUT_METHOD], $arguments);
    }

    /**
     * tag class registry 계약을 확인하고 초기화한다.
     *
     * @throws InvalidFrontendTagException tag class에 init() 메서드가 없을 때 발생한다.
     */
    private function initializeTag(string $tagClass): void
    {
        // frontend tag class는 init() 정적 초기화 메서드 계약을 반드시 구현해야 한다.
        if (! method_exists($tagClass, method: self::TAG_INIT_METHOD)) {
            throw new InvalidFrontendTagException([
                'name' => $tagClass,
            ]);
        }

        $tagClass::{self::TAG_INIT_METHOD}();
    }

    /**
     * tag class의 ReflectionClass를 캐시에서 가져온다.
     *
     * @param class-string $tagClass
     *
     * @throws ReflectionException
     */
    private function resolveReflectionClass(string $tagClass): ReflectionClass
    {
        $reflectionClassName = ltrim(
            $tagClass,
            characters: '\\',
        );

        return $this->reflectionCache[$reflectionClassName] ??= new ReflectionClass($tagClass);
    }
}
