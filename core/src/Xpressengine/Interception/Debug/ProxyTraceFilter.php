<?php

/**
 * Class ProxyTraceFilter
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Debug
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Debug;

use Error;
use Exception;
use Illuminate\Support\Str;
use ReflectionException;
use ReflectionProperty;
use Throwable;

/**
 * Class ProxyTraceFilter
 *
 * 디버그 오류 화면에서 XE interception proxy 프레임을 제외한 trace를 만든다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Debug
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyTraceFilter
{
    /**
     * generated proxy와 interception 실행기 프레임을 제거해 실제 호출 흐름을 먼저 보이게 한다.
     *
     * @throws ReflectionException
     */
    public function filter(Throwable $e): Throwable
    {
        $trace = $e->getTrace();

        // proxy/interception 내부 프레임만 제거하고,
        // Ignition 표시 순서가 깨지지 않도록 index를 다시 정렬한다.
        $filteredTrace = array_values(
            array_filter(
                $trace,
                fn (array $frame): bool => ! $this->isProxyFrame($frame),
            ),
        );

        if (count($filteredTrace) !== count($trace)) {
            $this->overwriteTraceProperty($e, $filteredTrace);
        }

        // 래핑된 예외도 같은 디버그 화면에 표시되므로 원인 체인 전체에서 proxy 프레임을 제거한다.
        if ($e->getPrevious() !== null) {
            $this->filter($e->getPrevious());
        }

        return $e;
    }

    /**
     * XE interception이 생성하거나 실행한 proxy 내부 프레임인지 확인한다.
     *
     * @param array<string, mixed> $frame
     */
    private function isProxyFrame(array $frame): bool
    {
        $class = (string) ($frame['class'] ?? '');

        if (str_starts_with($class, 'Proxy_')) {
            return true;
        }

        if (str_starts_with($class, 'Xpressengine\\Interception\\')) {
            return true;
        }

        $file = Str::replace('\\', '/', (string) ($frame['file'] ?? ''));

        return str_contains($file, $this->proxyPath());
    }

    /**
     * XE storage 경로가 커스텀된 환경에서는 Laravel 설정 경로를 기준으로 proxy 파일을 찾는다.
     */
    private function proxyPath(): string
    {
        // Laravel 앱이 준비된 런타임에서는 커스텀 storage 경로까지 반영해 proxy 위치를 계산한다.
        if (function_exists('app') && function_exists('storage_path')) {
            $application = \Illuminate\Container\Container::getInstance();

            if (method_exists($application, 'storagePath')) {
                return Str::replace('\\', '/', storage_path('app/interception/Proxy_'));
            }
        }

        return '/storage/app/interception/Proxy_';
    }

    /**
     * 디버그 화면에 표시할 trace만 필터링된 목록으로 교체한다.
     *
     * Ignition은 별도 trace payload를 받지 않고 Throwable::getTrace() 결과를 그대로 읽는다.
     * 예외 객체와 원인 체인은 유지하되, 렌더링 직전에 내부 trace 속성만 교체해
     * interception proxy 프레임이 오류 화면에 노출되지 않게 한다.
     *
     * @param array<int, array<string, mixed>> $trace
     *
     * @throws ReflectionException
     */
    private function overwriteTraceProperty(Throwable $e, array $trace): void
    {
        // PHP에서 Error와 Exception은 모두 Throwable을 구현하지만, 'trace' 프로퍼티는
        // Throwable 인터페이스가 아닌 Error와 Exception 각각의 클래스에 프라이빗으로 개별 정의되어 있습니다.
        // 따라서 ReflectionProperty를 가져오기 위해 인스턴스의 실제 타입(Error 또는 Exception)을 명확히 구분해야 합니다.
        $traceProperty = new ReflectionProperty(
            class: $e instanceof Error ? Error::class : Exception::class,
            property: 'trace',
        );

        $traceProperty->setValue($e, $trace);
    }
}
