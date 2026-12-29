<?php

/**
 * Class XeDynamicField
 *
 * @category    DynamicField
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Illuminate\View\Factory as ViewFactory;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\DynamicField\ConfigHandler as DynamicFieldConfigHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler as DynamicComponentRegisterHandler;

/**
 * Class XeDynamicField
 *
 * 동적필드(DynamicField) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static void addExistsTableName($name) 존재하는 동적 필드 테이블명 추가
 * @method static bool hasExistsTableName($name) 동적 필드 테이블 존재 여부 확인
 * @method static DynamicFieldConfigHandler getConfigHandler() 설정 핸들러 반환
 * @method static DynamicComponentRegisterHandler getRegisterHandler() 등록 핸들러 반환
 * @method static ViewFactory getViewFactory() 뷰 팩토리 반환
 * @method static void create(ConfigEntity $fieldConfigEntity, mixed $column = null) 새로운 동적 필드 생성
 *
 * @method static \Xpressengine\DynamicField\AbstractType|null get(string $group, string $id)
 *
 * @mixin DynamicFieldHandler
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeDynamicField extends Facade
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
        return DynamicFieldHandler::class;
    }
}
