<?php

/**
 * Class XePlugin
 *
 * @category    Plugin
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * Class XePlugin
 *
 * 플러그인(Plugin) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static PluginCollection getPlugins() 모든 플러그인 조회
 * @method static PluginCollection getAllPlugins(bool $refresh = false) 저장소의 모든 플러그인 조회
 * @method static PluginEntity|null getPlugin(string $id) 플러그인 조회
 * @method static void activatePlugin(string $id) 플러그인 활성화
 * @method static void deactivatePlugin(string $id) 플러그인 비활성화
 *
 * @see PluginHandler
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XePlugin extends Facade
{
    public const string STATUS_ACTIVATED = 'activated';

    public const string STATUS_DEACTIVATED = 'deactivated';

    public const string STATUS_INSTALLED = 'installed';

    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return PluginHandler::class;
    }
}
