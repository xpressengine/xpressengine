<?php

/**
 * Class XeConfig
 *
 * @category    Config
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
use Xpressengine\Config\ConfigManager;

/**
 * Class XeConfig
 *
 * 설정(Config) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static ConfigEntity add(string $group, array $collection, ?string $siteKey = null) 새로운 설정 생성
 * @method static mixed getVal(string $key, $default = null, bool $pure = false, ?string $siteKey = null) 설정값 조회
 * @method static mixed getPureVal(string $key, $default = null, ?string $siteKey = null) 순수 설정값 조회
 * @method static ConfigEntity|null get(string $group, bool $create = false, ?string $siteKey = null) 설정 객체 조회
 * @method static ConfigEntity getOrNew(string $group, ?string $siteKey = null) 설정 조회 또는 생성
 * @method static void setVal(string $key, $value, bool $toDesc = false, ?callable $filter = null, ?string $siteKey = null) 설정값 저장
 * @method static ConfigEntity set(string $group, array $collection, bool $toDesc = false, ?callable $filter = null, ?string $siteKey = null) 설정 저장 또는 갱신
 * @method static ConfigEntity put(string $group, array $collection, $toDesc = false, ?callable $filter = null, $siteKey = null) 설정 교체
 * @method static ConfigEntity modify(ConfigEntity $config) 설정 객체 갱신
 *
 * @mixin ConfigManager
 *
 * @category    Config
 * @package     Xpressengine\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeConfig extends Facade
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
        return ConfigManager::class;
    }
}
