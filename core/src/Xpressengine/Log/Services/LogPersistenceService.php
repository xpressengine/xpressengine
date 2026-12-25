<?php

/**
 * Class LogPersistenceService
 *
 * @category    Log
 * @package     Xpressengine\Log\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Traits\ForwardsCalls;
use Xpressengine\Log\Models\Log;
use Xpressengine\Log\Stores\LogStore;

/**
 * Class LogPersistenceService
 *
 * 로그 영속화/조회 연산을 애플리케이션 서비스 경계로 노출한다.
 *
 * - 로그 생성/조회 유스케이스가 스토어 구현 세부사항에 직접 결합되지 않게 한다.
 * - 레거시 호출 경로를 위해 스토어 동적 호출 위임 지점을 제공한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class LogPersistenceService
{
    use ForwardsCalls;

    /**
     * 로그 영속화 저장소를 주입한다.
     */
    public function __construct(
        private LogStore $logStore,
    ) {
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): mixed
    {
        $result = $this->forwardCallTo($this->logStore, $name, $arguments);

        return $result === $this->logStore ? $this : $result;
    }

    /**
     * 정규화된 로그 payload를 저장한다.
     *
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Log
    {
        return $this->logStore->create($attributes);
    }

    /**
     * 로그 모델 조회용 query builder 진입점을 반환한다.
     *
     * @return Builder<Log>
     */
    public function query(): Builder
    {
        return $this->logStore->query();
    }

    /**
     * 식별자로 로그 엔트리 하나를 조회한다.
     */
    public function find(string $id): ?Log
    {
        $model = $this->query()->find($id);

        return $model instanceof Log ? $model : null;
    }

    /**
     * 실제 저장소 구현을 외부 경계에 노출한다.
     */
    public function getStore(): LogStore
    {
        return $this->logStore;
    }
}
