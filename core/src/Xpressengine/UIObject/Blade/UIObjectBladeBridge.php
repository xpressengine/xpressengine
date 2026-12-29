<?php

/**
 * Class UIObjectBladeBridge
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

use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\DynamicComponent;
use Xpressengine\UIObject\Events\UIObjectAliasRegistered;

/**
 * Class UIObjectBladeBridge
 *
 * UIObject alias를 Laravel Blade component와 연결한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Blade
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectBladeBridge
{
    /**
     * Blade component prefix다.
     *
     * UIObject는 Blade에서 다음 형태로 사용된다.
     *
     * <x-uio::select />
     */
    private const string COMPONENT_PREFIX = 'uio';

    /**
     * Laravel Blade DynamicComponent alias다.
     *
     * UIObject component는 런타임에 component name을 해석할 수 있어야 하므로
     * DynamicComponent 등록 상태를 명시적으로 보장한다.
     */
    private const string DYNAMIC_COMPONENT_NAME = 'dynamic-component';

    /**
     * @var array<string, bool>
     */
    private array $registeredAliases = [];

    /**
     * 이벤트 구독 설정을 반환한다.
     *
     * @return array<class-string, string>
     *
     * @noinspection PhpUnusedParameterInspection
     */
    public function subscribe(Dispatcher $dispatcher): array
    {
        return [
            UIObjectAliasRegistered::class => 'bridgeAliasToBlade',
        ];
    }

    /**
     * UIObject alias 등록 이벤트를 받아 Blade bridge를 갱신한다.
     */
    public function bridgeAliasToBlade(UIObjectAliasRegistered $event): void
    {
        $this->registerAlias(
            $event->alias,
        );
    }

    /**
     * 단일 UIObject alias를 Blade component로 연결한다.
     */
    public function registerAlias(string $alias): void
    {
        $normalizedAlias = trim($alias);

        // 비어 있거나 이미 등록된 alias는 중복 처리하지 않는다.
        if ($normalizedAlias === '' || isset($this->registeredAliases[$normalizedAlias])) {
            return;
        }

        $this->ensureDynamicComponentRegistered();

        Blade::component(
            class: UIObjectViewComponent::class,
            alias: $this->componentAlias($normalizedAlias),
            prefix: self::COMPONENT_PREFIX,
        );

        $this->registeredAliases[$normalizedAlias] = true;
    }

    /**
     * DynamicComponent 등록을 보장한다.
     *
     * Blade component 등록은 전역 상태이므로 이미 등록된 경우에는 중복 등록하지 않는다.
     */
    private function ensureDynamicComponentRegistered(): void
    {
        $classComponentAliases = Blade::getClassComponentAliases();

        if (array_key_exists(self::DYNAMIC_COMPONENT_NAME, $classComponentAliases)) {
            return;
        }

        Blade::component(
            class: DynamicComponent::class,
            alias: self::DYNAMIC_COMPONENT_NAME,
        );
    }

    /**
     * UIObject alias를 Blade component alias로 정규화한다.
     */
    private function componentAlias(string $alias): string
    {
        return Str::kebab($alias);
    }
}
