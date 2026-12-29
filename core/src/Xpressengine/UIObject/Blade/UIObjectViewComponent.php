<?php

/**
 * Class UIObjectViewComponent
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Blade
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Blade;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;
use XeUI;

/**
 * Class UIObjectViewComponent
 *
 * Blade `<x-uio::...>` 표면을 기존 UIObject helper 호출로 중계한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Blade
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectViewComponent extends Component
{
    /**
     * Blade component 접두사.
     */
    private const string COMPONENT_PREFIX = 'uio-';

    /**
     * Laravel blade component payload에서 slot 목록을 보관하는 키다.
     */
    private const string LARAVEL_SLOTS_KEY = '__laravel_slots';

    /**
     * Blade 컴포넌트가 렌더링될 때 UIObject HTML을 즉시 반환한다.
     */
    public function render(): Closure
    {
        return function (array $data): string {
            $uiObjectData = $this->uiObjectData($data);

            return XeUI::create($this->alias(), $uiObjectData)->toHtml();
        };
    }

    /**
     * UIObject alias prefix를 제거한 뒤 helper에 넘길 component id를 반환한다.
     *
     * @return string UIObject alias
     */
    public function uiObjectAlias(): string
    {
        return $this->alias();
    }

    /**
     * Blade attribute bag과 slot을 UIObject helper용 payload로 변환한다.
     *
     * @return array<string, mixed>
     */
    public function uiObjectArguments(ComponentSlot|string|null $slot = null): array
    {
        $attributes = $this->attributes->getAttributes();
        $attributeBag = new UIObjectAttributeBag($attributes);

        return $attributeBag->toArguments($slot);
    }

    /**
     * Rendered UIObject output must not be compiled a second time as Blade source.
     */
    public function resolveView(): Closure
    {
        $render = $this->render();

        return static fn (array $data): HtmlString => new HtmlString($render($data));
    }

    /**
     * Blade component 이름에서 alias만 추출한다.
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    private function alias(): string
    {
        $componentName = (string) $this->componentName;

        if (str_contains($componentName, '::')) {
            $componentName = Str::after($componentName, '::');
        }

        $uioAlias = Str::replace(self::COMPONENT_PREFIX, '', $componentName);

        return Str::camel($uioAlias);
    }

    /**
     * Blade가 전달한 component data를 UIObject payload로 변환한다.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function uiObjectData(array $data): array
    {
        $attributes = $this->attributes($data);
        $slots = $this->slots($data);

        return array_merge($attributes, $slots);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        /** @var ComponentAttributeBag $attributes */
        $attributes = $data['attributes'];

        return $attributes->getIterator()->getArrayCopy();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function slots(array $data): array
    {
        /** @var array<string, mixed> $namedSlots */
        $namedSlots = $data[self::LARAVEL_SLOTS_KEY] ?? [];

        $slotKey = array_keys($namedSlots) ?: [];
        $slotKey[] = 'slot';

        return Arr::only($data, $slotKey);
    }
}
