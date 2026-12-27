<?php

/**
 * Class DefaultSkinStore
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

/**
 * Class DefaultSkinStore
 *
 * 설정 파일에서 주입된 target별 기본 Skin 선택 정보를 보관한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DefaultSkinStore
{
    /**
     * @param array<string, string> $defaultSkins
     * @param array<string, string> $defaultSettingsSkins
     */
    public function __construct(
        private array $defaultSkins = [],
        private array $defaultSettingsSkins = [],
    ) {
    }

    /**
     * target에 연결된 기본 Skin id를 조회한다.
     */
    public function getSkin(string $target): ?string
    {
        return array_get($this->defaultSkins, $target);
    }

    /**
     * target별 기본 Skin id를 runtime mapping에 반영한다.
     *
     * 설정 파일에서 주입된 기본값을 요청 처리 중 갱신할 때 사용한다.
     */
    public function setSkin(string $target, string $skinId): void
    {
        $this->defaultSkins[$target] = $skinId;
    }

    /**
     * target에 연결된 기본 settings Skin id를 조회한다.
     */
    public function getSettingsSkin(string $target): ?string
    {
        return array_get($this->defaultSettingsSkins, $target);
    }

    /**
     * target별 기본 settings Skin id를 runtime mapping에 반영한다.
     *
     * 일반 Skin과 settings Skin의 기본 선택값을 분리해서 유지한다.
     */
    public function setSettingsSkin(string $target, string $skinId): void
    {
        $this->defaultSettingsSkins[$target] = $skinId;
    }
}
