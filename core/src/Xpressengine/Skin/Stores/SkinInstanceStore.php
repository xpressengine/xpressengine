<?php

/**
 * Class SkinInstanceStore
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

use Xpressengine\Config\ConfigManager as ConfigStore;
use Xpressengine\Skin\Values\SkinTarget;

/**
 * Class SkinInstanceStore
 *
 * target별 선택 Skin과 Skin 설정값을 Config 저장소에 읽고 쓴다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinInstanceStore
{
    /**
     * 선택된 Skin id를 저장하는 Config prefix다.
     */
    private const string PREFIX_KEY_SELECTED = 'skins.selected';

    /**
     * Skin 설정값을 저장하는 Config prefix다.
     */
    private const string PREFIX_KEY_CONFIGS = 'skins.configs';

    /**
     * desktop mode 선택값 key다.
     */
    public const string SKIN_MODE_DESKTOP = 'desktop';

    /**
     * mobile mode 선택값 key다.
     */
    public const string SKIN_MODE_MOBILE = 'mobile';

    public function __construct(
        private ConfigStore $configStore,
    ) {
    }

    public function removeInstanceSelection(string $module, string $instanceId, ?string $siteKey): void
    {
        $key = SkinTarget::buildStoreKey($module, $instanceId);
        $this->configStore->removeByName($this->makeStoreKey(self::PREFIX_KEY_SELECTED, $key), $siteKey);
    }

    /**
     * store key에 저장된 선택 Skin id를 mode 기준으로 조회한다.
     *
     * mode를 생략하면 desktop/mobile 전체 매핑을 반환하고, 지정하면 해당 mode 값만 반환한다.
     *
     * @return array|string|null
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function getSelectedSkin($key, $mode = null)
    {
        $key = $this->makeStoreKey(self::PREFIX_KEY_SELECTED, $key);

        if ($mode === null) {
            $config = $this->configStore->get($key);

            return $config->getPureAll();
        }

        return $this->configStore->getPureVal(
            "{$key}.{$mode}",
        );
    }

    /**
     * mode별 선택 Skin id를 저장한다.
     *
     * `$skinId`가 없으면 `$mode`를 mobile/desktop mapping으로 간주하는 legacy 호출을 지원한다.
     * 입력 형태가 둘로 갈리는 기존 호출부를 흡수하기 위한 호환 경계다.
     *
     * @param string|array<string, string|null> $mode
     */
    public function setSelectedSkin($key, array|string $mode, $skinId = null): void
    {
        $storeKey = $this->makeStoreKey(self::PREFIX_KEY_SELECTED, $key);

        $selectedSkins = $skinId === null ? $mode : [
            $mode => $skinId,
        ];

        if (! is_array($selectedSkins)) {
            $selectedSkins = [];
        }

        $desktop = array_get($selectedSkins, self::SKIN_MODE_DESKTOP);
        $mobile = array_get($selectedSkins, self::SKIN_MODE_MOBILE);

        if (isset($desktop)) {
            $this->setDesktopSelectedSkinValue($storeKey, $desktop);
        }

        if (isset($mobile)) {
            $this->setMobileSelectedSkinValue($storeKey, $mobile);
        }
    }

    /**
     * target key에 저장된 Skin 설정값 전체 또는 특정 Skin 설정값을 조회한다.
     *
     * 전체 조회와 skinId 단일 조회를 같은 경계에서 처리한다.
     *
     * @return mixed
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function getConfigs($key, $skinId = null)
    {
        $key = $this->makeStoreKey(self::PREFIX_KEY_CONFIGS, $key);

        if ($skinId === null) {
            $config = $this->configStore->get($key);

            return $config->getPureAll();
        }

        return $this->configStore->getPureVal("{$key}.{$skinId}", []);
    }

    /**
     * target key에 Skin 설정값 전체 또는 특정 Skin 설정값을 저장한다.
     *
     * 전체 mapping 저장과 개별 skin config 저장을 같은 API로 받아서 legacy 호출을 유지한다.
     */
    public function setConfigs($key, array|string $skinId, ?array $config = null): void
    {
        $storeKey = $this->makeStoreKey(self::PREFIX_KEY_CONFIGS, $key);

        if ($config === null) {
            $this->configStore->set($storeKey, is_array($skinId) ? $skinId : []);

            return;
        }

        $this->configStore->setVal("{$storeKey}.{$skinId}", $config);
    }

    /**
     * Config 저장소 prefix와 target key를 실제 Config key로 결합한다.
     *
     * prefix와 target을 한 곳에서 합쳐야 저장 규칙이 흩어지지 않는다.
     *
     * @param self::PREFIX_KEY_SELECTED|self::PREFIX_KEY_CONFIGS $type
     */
    private function makeStoreKey(string $type, $key): string
    {
        return "{$type}.{$key}";
    }

    /**
     * desktop mode 선택 Skin id를 Config 저장소에 반영한다.
     */
    private function setDesktopSelectedSkinValue(string $storeKey, $selectedSkinId): void
    {
        $this->configStore->setVal(
            key: "{$storeKey}.".self::SKIN_MODE_DESKTOP,
            value: $selectedSkinId,
        );
    }

    /**
     * mobile mode 선택 Skin id를 Config 저장소에 반영한다.
     */
    private function setMobileSelectedSkinValue(string $storeKey, $selectedSkinId): void
    {
        $this->configStore->setVal(
            key: "{$storeKey}.".self::SKIN_MODE_MOBILE,
            value: $selectedSkinId,
        );
    }
}
