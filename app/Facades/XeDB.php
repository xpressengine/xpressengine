<?php

/**
 * Class XeDB
 *
 * @category    Database
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Closure;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\VirtualConnectionInterface;

/**
 * Class XeDB
 *
 * 데이터베이스(Database) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 * 데이터베이스 연결, 쿼리 빌더, 마이그레이션 등을 관리합니다.
 *
 * @method static VirtualConnectionInterface connection($name = null) 데이터베이스 연결 인스턴스 반환
 * @method static void purge($name = null) 데이터베이스 연결 해제 및 캐시 제거
 * @method static void disconnect($name = null) 데이터베이스 연결 해제
 * @method static VirtualConnectionInterface reconnect($name = null) 데이터베이스 재연결
 * @method static string getDefaultConnection() 기본 연결 이름 반환
 * @method static void setDefaultConnection($connectionName) 기본 연결 이름 설정
 * @method static array supportedDrivers() 지원되는 모든 드라이버 목록 반환
 * @method static array availableDrivers() 실제로 사용 가능한 모든 드라이버 목록 반환
 * @method static void extend($name, callable $resolver) 확장 연결 리졸버 등록
 * @method static array getConnections() 생성된 모든 연결 반환
 * @method static mixed transaction(Closure $callback, int $attempts = 1) 트랜잭션 내에서 클로저 실행
 * @method static void beginTransaction() 트랜잭션 시작
 * @method static void commit() 트랜잭션 커밋
 * @method static void rollback() 트랜잭션 롤백
 * @method static void rollBack() 트랜잭션 롤백
 * @method static int transactionLevel() 현재 트랜잭션 중첩 수준 반환
 * @method static void afterCommit(callable $callback) 트랜잭션 커밋 후 콜백 실행
 * @method static DynamicQuery table(string $table, ?string $as = null) 테이블 쿼리 반환
 *
 * @see DatabaseHandler
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeDB extends Facade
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
        return DatabaseHandler::class;
    }
}
