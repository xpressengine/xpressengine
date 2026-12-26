<?php

/**
 * Class XeDocument
 *
 * @category    Document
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
use Xpressengine\Document\ConfigHandler;
use Xpressengine\Document\DocumentHandler;
use Xpressengine\Document\InstanceManager;
use Xpressengine\Document\Models\Document;

/**
 * Class XeDocument
 *
 * 문서(Document) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static ConfigHandler getConfigHandler() 설정 핸들러 반환
 * @method static InstanceManager getInstanceManager() 인스턴스 관리자 반환
 * @method static ConfigEntity createInstance($instanceId, $params = []) 새로운 문서 인스턴스 생성
 * @method static void destroyInstance($instanceId, $chunk = 100) 문서 인스턴스 삭제
 * @method static array proxyOption(?ConfigEntity $config = null) 데이터베이스 프록시 옵션 반환
 * @method static Document add(array $attributes) 새로운 문서 추가
 *
 * @mixin DocumentHandler
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeDocument extends Facade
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
        return DocumentHandler::class;
    }
}
