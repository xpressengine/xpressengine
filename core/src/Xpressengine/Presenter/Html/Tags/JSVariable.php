<?php

/**
 * Class JSVariable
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

use Illuminate\Support\Arr;
use Illuminate\Support\Js;
use JsonException;
use Spatie\Html\Exceptions\InvalidHtml;
use Spatie\Html\Html;
use Xpressengine\Presenter\Html\Constants\OutputLocation;
use Xpressengine\Presenter\Html\Tags\Concerns\LocatableTrait;

/**
 * Class JSVariable
 *
 * Presenter frontend registry에 안전하게 직렬화된 window 변수를 등록한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class JSVariable
{
    use LocatableTrait;

    /**
     * location별 JavaScript 변수 선언 목록.
     *
     * 배열 구조는 다른 frontend tag registry와 같은 `<area>.<position>` dot key를 따른다.
     *
     * @var array<string, array<string, array<string, JSVariable>>>
     */
    private static array $variables = [];

    /**
     * window 변수 key와 값을 보관한다.
     */
    public function __construct(
        private readonly string $key,
        private readonly mixed $value,
    ) {
    }

    /**
     * static registry를 초기화한다.
     *
     * @param array<string, array<string, array<string, JSVariable>>> $variables
     */
    public static function init(array $variables = []): void
    {
        self::$variables = $variables;
    }

    /**
     * 지정 location의 변수 선언을 디버깅용 주석과 함께 출력한다.
     */
    public static function output(string $location = OutputLocation::BODY_APPEND): string
    {
        $output = '';

        /** @var array<string, JSVariable>|null $variables */
        $variables = Arr::get(self::$variables, $location);

        if ($variables === null || $variables === []) {
            return $output;
        }

        foreach ($variables as $variable) {
            $output .= $variable->render().PHP_EOL;
        }

        return $output;
    }

    /**
     * 현재 변수 선언을 지정 location에 등록한다.
     */
    public function load(): self
    {
        foreach ($this->getLocations() as $location) {
            self::$variables = Arr::add(self::$variables, $location, []);

            [$element, $position] = explode(OutputLocation::SEPARATOR, $location);
            self::$variables[$element][$position][$this->key] = $this;
        }

        return $this;
    }

    /**
     * 전역 변수 선언 script를 만든다.
     *
     * @throws JsonException 변수 key를 JSON 문자열로 만들 수 없을 때 발생한다.
     * @throws InvalidHtml
     */
    public function render(): string
    {
        $windowKey = json_encode($this->key, JSON_THROW_ON_ERROR);
        $windowValue = Js::from($this->value);
        $script = sprintf('window[%s] = %s;', $windowKey, $windowValue);

        return (new Html())
            ->element('script')
            ->html($script)
            ->toHtml();
    }

    /**
     * 기본 출력 위치를 반환한다.
     *
     * @return string[]
     */
    protected function defaultLocations(): array
    {
        return [OutputLocation::BODY_APPEND];
    }
}
