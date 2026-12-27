<?php

/**
 * Class XeDraft
 *
 * @category    Draft
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Draft\DraftEntity;
use Xpressengine\Draft\DraftHandler;

/**
 * Class XeDraft
 *
 * 임시저장(Draft) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static DraftEntity[] get($key) 특정 키의 모든 임시저장 목록 조회
 * @method static DraftEntity|null getById($id) 고유 ID로 임시저장 데이터 조회
 * @method static DraftEntity|null getAuto($key) 자동 저장된 최신 데이터 조회
 * @method static DraftEntity|null set($key, $val, array $etc = [], $isAuto = false) 새로운 임시저장 데이터 생성
 * @method static DraftEntity|null put($id, $val, array $etc = []) 기존 임시저장 데이터 갱신
 * @method static void remove(DraftEntity $draft) 임시저장 데이터 삭제
 * @method static bool exists($key) 특정 키의 임시 데이터 존재 여부 확인
 *
 * @see DraftHandler
 *
 * @category    Draft
 * @package     Xpressengine\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeDraft extends Facade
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
        return DraftHandler::class;
    }
}
