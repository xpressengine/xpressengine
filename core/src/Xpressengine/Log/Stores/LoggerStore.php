<?php

/**
 * Class LoggerStore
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

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Foundation\Application;
use Xpressengine\Log\Enums\LoggerGroupKey;
use Xpressengine\Log\Exceptions\LogLoggerException;
use Xpressengine\Log\Loggers\Concerns\LoggerInterface;
use Xpressengine\Register\Container as RegisterContainer;

/**
 * Class LoggerStore
 *
 * logger 등록 정보 조회와 인스턴스 캐시 관리를 담당한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class LoggerStore
{
    public function __construct(
        private Application $application,
        private RegisterContainer $registerContainer,
    ) {
    }

    /**
     * 로거가 등록되는 register key 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public function listLoggerKeys(): array
    {
        return LoggerGroupKey::values();
    }

    /**
     * 지정한 group key에 logger 클래스를 동적으로 추가한다.
     *
     * @param class-string<LoggerInterface> $loggerClass
     *
     * @throws LogLoggerException
     */
    public function appendLogger(string $loggerKey, string $loggerClass): void
    {
        $this->assertValidLoggerKey($loggerKey);

        if (! is_subclass_of($loggerClass, LoggerInterface::class)) {
            return;
        }

        $this->registerContainer->push(
            $loggerKey,
            $loggerClass::getLoggerId(),
            $loggerClass,
        );
    }

    /**
     * 지정한 logger key에 등록된 로거 ID 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public function listLoggerIds(?string $loggerKey = null): array
    {
        $loggerKey ??= LoggerGroupKey::ADMIN->value;

        $this->assertValidLoggerKey(
            loggerKey: $loggerKey,
        );

        $loggers = $this->registerContainer->get($loggerKey, []);

        if (! is_array($loggers)) {
            return [];
        }

        return array_values(
            array_filter(
                array_keys($loggers),
                is_string(...),
            ),
        );
    }

    /**
     * 모든 logger key를 통합한 로거 클래스 맵을 반환한다.
     *
     * @return array<string, class-string<LoggerInterface>>
     */
    public function listLoggerClasses(): array
    {
        /** @var array<string, class-string<LoggerInterface>> $loggers */
        $loggers = [];

        foreach ($this->listLoggerKeys() as $loggerKey) {
            $targets = $this->registerContainer->get($loggerKey, []);

            if (! is_array($targets)) {
                continue;
            }

            foreach ($targets as $id => $class) {
                if (! is_string($id)) {
                    continue;
                }

                if (! is_string($class)) {
                    continue;
                }

                if (! is_subclass_of($class, LoggerInterface::class)) {
                    continue;
                }

                $loggers[$id] = $class;
            }
        }

        return $loggers;
    }

    /**
     * 로거 ID(+선택 group key)에 매핑된 로거 인스턴스를 반환한다.
     *
     * - 생성된 인스턴스는 메모리 캐시에 저장해 재사용한다.
     *
     * @throws BindingResolutionException
     */
    public function resolveLogger(string $loggerId, ?string $loggerKey = null): ?LoggerInterface
    {
        $loggerKey ??= LoggerGroupKey::ADMIN->value;

        $this->assertValidLoggerKey(
            loggerKey: $loggerKey,
        );

        // loggerKey 그룹에 등록된 logger 선언 맵을 조회한다.
        $registeredLoggers = $this->registerContainer->get($loggerKey, []);

        // register 구조가 배열이 아니거나 요청한 loggerId가 없으면 해석 실패로 본다.
        if (! is_array($registeredLoggers) || ! isset($registeredLoggers[$loggerId])) {
            return null;
        }

        // loggerId에 매핑된 클래스명을 꺼낸다.
        $class = $registeredLoggers[$loggerId];

        // 유효한 클래스 문자열인지, 실제 클래스가 존재하는지,
        // 그리고 로거 인터페이스 계약을 준수하는지 검증한다.
        if (! is_string($class) || ! class_exists($class) || ! is_subclass_of(
            $class,
            LoggerInterface::class,
        )) {
            return null;
        }

        return $this->application->make($class);
    }

    /**
     * 정의되지 않은 logger key 사용을 조기 차단해 호출 경계를 고정한다.
     *
     * @throws LogLoggerException
     */
    private function assertValidLoggerKey(string $loggerKey): void
    {
        if (! in_array($loggerKey, LoggerGroupKey::values(), true)) {
            throw LogLoggerException::invalidLoggerKey($loggerKey);
        }
    }
}
