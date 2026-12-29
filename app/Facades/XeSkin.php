<?php

/**
 * Class XeSkin
 *
 * @category    Skin
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Xpressengine\Skin\Facades\Skin;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Skin\Stores\SkinInstanceStore;

/**
 * Class XeSkin
 *
 * Xpressengine Skin facade를 앱 레벨에서 재노출한다.
 *
 * @method static SkinInstanceStore getStore()
 * @method static array<string, string> getClassList(array|string $target, bool $isSettings = false)
 * @method static SkinEntity|null get(string $id, ?array $config = null) 스킨 엔티티 조회
 * @method static bool has(string $id) 스킨 존재 여부 확인
 * @method static array<string, SkinEntity> getList(array|string $target, bool $isSettings = false) 스킨 목록 조회
 * @method static array<string, SkinEntity> getListSupportingMobile(array|string $target, bool $isSettings = false) 모바일 지원 스킨 목록 조회
 * @method static array<string, SkinEntity> getListSupportingDesktop(array|string $target, bool $isSettings = false) 데스크톱 지원 스킨 목록 조회
 * @method static SkinEntity getAssigned(array|string $target, ?string $mode = null) 할당된 스킨 엔티티 조회
 * @method static SkinEntity getAssignedSkinEntity(array|string $target, ?string $mode = null) 할당된 스킨 엔티티 조회
 * @method static SkinEntity getAssignedSettings(array|string $target) 설정용 스킨 엔티티 조회
 * @method static void assign(array|string $target, SkinEntity $skinEntity, string $mode = SkinInstanceStore::SKIN_MODE_DESKTOP) 스킨 할당
 * @method static void saveConfig(array|string $target, SkinEntity $skinEntity)
 * @method static mixed getConfig(array|string $target, string|SkinEntity $skin)
 * @method static mixed renderSettingSkin(string $skinId, string $skinInstanceId)
 * @method static void setDefaultSkin(string $target, string $skinId) 기본 스킨 설정
 * @method static void setDefaultSettingsSkin(string $target, string $skinId) 기본 settings 스킨 설정
 *
 * @see SkinHandler
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeSkin extends Skin
{
}
