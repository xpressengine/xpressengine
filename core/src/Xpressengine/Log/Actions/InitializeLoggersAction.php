<?php

/**
 * Class InitializeLoggersAction
 *
 * @category    Log
 * @package     Xpressengine\Log\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Actions;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Foundation\Application;
use Xpressengine\Log\Stores\LoggerStore;

/**
 * Class InitializeLoggersAction
 *
 * 등록된 logger를 순회하며 애플리케이션 부트 시점 초기화를 실행한다.
 *
 * - LoggerStore에 선언된 logger key/id를 기준으로 초기화 대상을 결정한다.
 * - logger 인스턴스 생성/조회는 Store에 위임하고, Action은 initLogger 호출만 수행한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class InitializeLoggersAction
{
    /**
     * logger 조회/초기화 책임을 Store에 위임한다.
     */
    public function __construct(
        private LoggerStore $loggerStore,
    ) {
    }

    /**
     * 등록된 logger들의 init hook을 실행한다.
     *
     * - 개별 logger가 선택적일 수 있으므로 resolve 실패(null)는 건너뛴다.
     *
     * @throws BindingResolutionException
     */
    public function execute(Application $application): void
    {
        foreach ($this->loggerStore->listLoggerKeys() as $loggerKey) {
            foreach ($this->loggerStore->listLoggerIds($loggerKey) as $loggerId) {
                $logger = $this->loggerStore->resolveLogger($loggerId, $loggerKey);

                $logger?->initLogger($application);
            }
        }
    }
}
