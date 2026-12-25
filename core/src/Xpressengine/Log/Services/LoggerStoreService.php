<?php

/**
 * Class LoggerStoreService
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

use Xpressengine\Log\Loggers\Concerns\LoggerInterface;
use Xpressengine\Log\Stores\LoggerStore;

/**
 * Class LoggerStoreService
 *
 * Controller/Service 계층에서 logger 조회 기능을 노출하는 애플리케이션 서비스.
 *
 * @category    Log
 * @package     Xpressengine\Log\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class LoggerStoreService
{
    /**
     * logger 조회 저장소를 주입한다.
     */
    public function __construct(
        private LoggerStore $loggerStore,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function listLoggerKeys(): array
    {
        return $this->loggerStore->listLoggerKeys();
    }

    /**
     * @return array<int, string>
     */
    public function listLoggerIds(?string $loggerKey = null): array
    {
        return $this->loggerStore->listLoggerIds($loggerKey);
    }

    /**
     * @return array<string, class-string<LoggerInterface>>
     */
    public function listLoggerClasses(): array
    {
        return $this->loggerStore->listLoggerClasses();
    }

    /**
     * logger ID(+선택 group key)로 로거 인스턴스를 조회한다.
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    public function resolveLogger(string $loggerId, ?string $loggerKey = null): ?LoggerInterface
    {
        return $this->loggerStore->resolveLogger($loggerId, $loggerKey);
    }
}
