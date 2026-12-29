<?php

/**
 * Class Skin
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Skin\Stores\SkinInstanceStore;

/**
 * Class Skin
 *
 * Skin 도메인의 주요 기능을 정적 API로 노출한다.
 *
 * 이 facade는 `xe.skin` alias와 연결된 `SkinHandler`를 감싸서
 * skin 조회, 할당, 기본값 설정, 설정값 조회를 같은 공개 경계에서 제공한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @method static SkinInstanceStore getStore()
 * @method static SkinEntity|null get(string $id, ?array $config = null)
 * @method static bool has(string $id)
 * @method static array<string, string> getClassList(array|string $target, bool $isSettings = false)
 * @method static array<string, SkinEntity> getList(array|string $target, bool $isSettings = false)
 * @method static array<string, SkinEntity> getListSupportingMobile(array|string $target, bool $isSettings = false)
 * @method static array<string, SkinEntity> getListSupportingDesktop(array|string $target, bool $isSettings = false)
 * @method static SkinEntity getAssigned(array|string $target, ?string $mode = null)
 * @method static SkinEntity getAssignedSkinEntity(array|string $target, ?string $mode = null)
 * @method static SkinEntity getAssignedSettings(array|string $target)
 * @method static void assign(array|string $target, SkinEntity $skinEntity, string $mode = SkinInstanceStore::SKIN_MODE_DESKTOP)
 * @method static void saveConfig(array|string $target, SkinEntity $skinEntity)
 * @method static mixed getConfig(array|string $target, string|SkinEntity $skin)
 * @method static SkinEntity|null buildSkinEntity(string $skinId, ?array $config = null)
 * @method static array<string, SkinEntity> buildSkinEntities(array|string $target)
 * @method static array<string, SkinEntity> buildSettingsSkinEntities(array|string $target)
 * @method static SkinEntity buildAssignedSkinEntity(array|string $target, ?string $deviceMode = null, ?string $instanceId = null)
 * @method static SkinEntity buildAssignedSettingsSkinEntity(string $target)
 * @method static array<string, SkinEntity> buildAssignedSkinEntityByDevices(array|string $target, array $deviceModes, ?string $instanceId = null)
 * @method static void setDefaultSkin(string $target, string $skinId)
 * @method static void setDefaultSettingsSkin(string $target, string $skinId)
 * @method static string mergeKey(array|string $target, ?string $instanceId = null)
 *
 * @see SkinHandler
 */
class Skin extends Facade
{
    /**
     * 퍼사드를 SkinHandler 클래스 바인딩에 직접 연결한다.
     */
    protected static function getFacadeAccessor(): string
    {
        return SkinHandler::class;
    }
}
