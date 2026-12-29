<?php

/**
 * Class SkinComponentStore
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Stores;

use Xpressengine\Plugin\PluginRegister;

/**
 * Class SkinComponentStore
 *
 * PluginRegister에서 Skin component class 목록을 읽는 adapter다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinComponentStore
{
    /**
     * 일반 Skin component 조회에 사용하는 PluginRegister type key다.
     */
    private const string SKIN_TYPE = 'skin';

    /**
     * 설정 화면용 Skin component 조회에 사용하는 PluginRegister type key다.
     */
    private const string SETTINGS_SKIN_TYPE = 'settingsSkin';

    public function __construct(
        private PluginRegister $pluginRegister,
    ) {
    }

    /**
     * 등록된 component id가 class 문자열일 때만 Skin 후보로 반환한다.
     *
     * PluginRegister가 null이나 배열을 돌려줄 수 있으므로 도메인 경계에서 문자열만 남긴다.
     */
    public function findSkinClass(string $skinId): ?string
    {
        $componentClass = $this->pluginRegister->get(
            $skinId,
        );

        return is_string($componentClass) ? $componentClass : null;
    }

    /**
     * target과 Skin type에 맞는 component class 목록을 조회한다.
     *
     * settings Skin 여부에 따라 조회 key만 바꾸고, 반환값은 문자열 class 배열로 정규화한다.
     *
     * @return array<string, string>
     */
    public function resolveSkinClasses(string $target, bool $isSettings = false): array
    {
        $componentTypeKey = $target.PluginRegister::KEY_DELIMITER.$this->componentType($isSettings);

        $componentClasses = $this->pluginRegister->get(
            $componentTypeKey,
        );

        if (! is_array($componentClasses)) {
            return [];
        }

        return array_filter(
            $componentClasses,
            is_string(...),
        );
    }

    /**
     * settings Skin 여부를 PluginRegister component type key로 변환한다.
     *
     * Skin과 settings Skin의 component namespace를 분리해서 조회한다.
     */
    private function componentType(bool $isSettings): string
    {
        return $isSettings ? self::SETTINGS_SKIN_TYPE : self::SKIN_TYPE;
    }
}
