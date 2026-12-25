<?php

/**
 * Class LogStore
 *
 * @category    Log
 * @package     Xpressengine\Log\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Stores;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Xpressengine\Log\Models\Log;

/**
 * Class LogStore
 *
 * `admin_log` 모델 경계의 생성/수정/조회 연산을 캡슐화한다.
 *
 * - 로그 모델 인스턴스 생성과 쿼리 진입점을 일관된 API로 제공한다.
 * - 저장소 호출부(LogPersistenceService/Action)가 모델 구현 세부사항에 직접 의존하지 않게 한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LogStore
{
    /**
     * 명시되지 않은 호출을 모델 인스턴스로 위임한다.
     *
     * @param array<int, mixed> $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->createModel()->{$method}(...$parameters);
    }

    /**
     * 정규화된 로그 payload를 한 행으로 생성한다.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Log
    {
        return $this->query()->create($data);
    }

    /**
     * 기존 로그 모델에 변경 payload를 적용한다.
     *
     * @param array<string, mixed> $data
     */
    public function update(Log $log, array $data = []): Log
    {
        $log->update($data);

        return $log;
    }

    /**
     * 로그 행을 삭제한다.
     *
     * @throws Exception
     */
    public function delete(Log $log): ?bool
    {
        return $log->delete();
    }

    /**
     * `Log` 모델 고정 전제에서 새 모델 인스턴스를 생성한다.
     */
    public function createModel(): Log
    {
        return new Log();
    }

    /**
     * @return Builder<Log>
     */
    public function query(): Builder
    {
        return Log::query();
    }
}
