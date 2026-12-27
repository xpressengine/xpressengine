<?php

/**
 * Class UIObjectComponentStore
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Stores;

use Xpressengine\Plugin\PluginRegister;

/**
 * Class UIObjectComponentStore
 *
 * PluginRegister 경계에서 UIObject component 조회를 담당한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class UIObjectComponentStore
{
    /**
     * PluginRegister에서 UIObject component가 저장되는 최상위 key다.
     */
    private const string COMPONENT_GROUP_KEY = 'uiobject';

    /**
     * UIObject component 조회에 필요한 PluginRegister 읽기 경계를 고정한다.
     */
    public function __construct(
        private PluginRegister $pluginRegister,
    ) {
    }

    /**
     * 축약 id를 포함한 조회 요청을 정규화해 등록된 component class를 반환한다.
     */
    public function get(string $id): ?string
    {
        /** @var string|null $componentClass */
        $componentClass = $this->pluginRegister->get(
            $this->normalizeComponentId($id),
        );

        return $componentClass;
    }

    /**
     * UIObject 전체 목록이 필요한 설정/관리 화면을 위해 등록 상태를 그대로 반환한다.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        /** @var array<string, string> $components */
        $components = $this->pluginRegister->get(self::COMPONENT_GROUP_KEY) ?? [];

        return $components;
    }

    /**
     * 레거시 축약 표기를 레지스트리의 정식 UIObject component id 형식으로 보완한다.
     */
    private function normalizeComponentId(string $id): string
    {
        if (str_starts_with($id, self::COMPONENT_GROUP_KEY)) {
            return $id;
        }

        return self::COMPONENT_GROUP_KEY.'/'.$id;
    }
}
