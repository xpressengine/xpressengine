<?php

/**
 * Class XeSettings
 *
 * @category    Settings
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Settings\SettingsMenu;

/**
 * Class XeSettings
 *
 * 설정(Settings) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static array getPermissionList(bool $groupByTab = true) 관리 권한 목록 조회
 * @method static SettingsMenu|null getSelectedMenu(bool $isSuper) 현재 요청의 선택 메뉴 조회
 * @method static array<int, SettingsMenu> getSettingsMenus(bool $isSuper) 노출 가능한 설정 메뉴 목록 조회
 * @method static void setConfig(string $configName, array $config) 설정 데이터 저장
 * @method static ConfigEntity getConfig(string $config) 설정 데이터 조회
 *
 * @see SettingsHandler
 *
 * @category    Settings
 * @package     Xpressengine\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeSettings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SettingsHandler::class;
    }
}
