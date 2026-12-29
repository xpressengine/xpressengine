<?php

/**
 * Class XeSite
 *
 * @category    Site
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
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;

/**
 * Class XeSite
 *
 * 사이트(Site) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static Site|null getCurrentSite() 현재 사이트 조회
 * @method static string getCurrentSiteKey() 현재 사이트 키 조회
 * @method static void setCurrentSite(Site $site) 현재 사이트 설정
 * @method static Site|null findBy(string $column, mixed $value) 조건에 맞는 사이트 조회
 * @method static ConfigEntity|null getSiteConfig(?string $siteKey = null) 사이트 설정 엔티티 조회
 * @method static void putSiteConfig(ConfigEntity $config) 사이트 설정 저장
 * @method static string|null getDefaultMenuEntityId(?string $siteKey = null) 기본 메뉴 ID 조회
 * @method static void setDefaultMenuEntityId(string $menuId, ?string $siteKey = null) 기본 메뉴 ID 설정
 * @method static string|null getHomeInstanceId(?string $siteKey = null) 홈 인스턴스 ID 조회
 * @method static void setHomeInstanceId(string $instanceId, ?string $siteKey = null) 홈 인스턴스 ID 설정
 * @method static mixed getSiteConfigValue(string $key, ?string $siteKey = null) 사이트 설정값 조회
 * @method static Site create(array $attributes) 새로운 사이트 생성
 * @method static bool|int deleteByHost(string $host) 호스트로 사이트 삭제
 *
 * @see SiteHandler
 *
 * @category    Site
 * @package     Xpressengine\Site
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeSite extends Facade
{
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
        return SiteHandler::class;
    }
}
