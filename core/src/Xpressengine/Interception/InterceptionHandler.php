<?php

/**
 * Class InterceptionHandler
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception;

use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;
use Xpressengine\Interception\Advisor\Advisor;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\Exceptions\DuplicateAdvisorNameException;
use Xpressengine\Interception\Exceptions\InvalidAdvisorNameException;
use Xpressengine\Interception\Exceptions\InvalidClassNameException;
use Xpressengine\Interception\Exceptions\InvalidMethodNameException;
use Xpressengine\Interception\Exceptions\InvalidPointCutFormatException;
use Xpressengine\Interception\Proxy\ProxyGenerator;
use Xpressengine\Interception\Values\AdvisorName;
use Xpressengine\Interception\Values\ClassName;
use Xpressengine\Interception\Values\PointCut;

/**
 * Class InterceptionHandler
 *
 * Advisor 등록과 프록시 생성 진입점을 제공하는 Interception 서비스다.
 *
 * - 외부 입력을 값 객체와 내부 메타데이터 구조로 정규화한다.
 * - advisor 저장소와 프록시 생성기를 하나의 런타임 진입점으로 묶는다.
 * - 프록시 생성 실패 시 cleanup 후 재시도 경계를 이 클래스에서 관리한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InterceptionHandler
{
    /**
     * @var array<string, string>
     */
    private array $proxyList = [];

    /**
     * advisor 저장소와 프록시 생성기를 하나의 런타임 서비스로 묶는다.
     */
    public function __construct(
        private readonly AdvisorRegistry $advisorRegistry,
        private readonly ProxyGenerator $proxyGenerator,
    ) {
    }

    /**
     * 현재 advisor 저장소를 반환한다.
     */
    public function getAdvisorCollection(): AdvisorRegistry
    {
        return $this->advisorRegistry;
    }

    /**
     * PointCut과 우선순위 메타데이터를 정규화해 advisor를 등록한다.
     *
     * @param PointCut|string|array<int, PointCut|string> $pointCut
     * @param AdvisorName|string|array<string, string|array{
     *     before?: string|list<string>,
     *     after?: string|list<string>
     * }> $advisorInfo
     *
     * @throws DuplicateAdvisorNameException
     * @throws InvalidAdvisorNameException
     * @throws InvalidClassNameException
     * @throws InvalidMethodNameException
     * @throws InvalidPointCutFormatException
     */
    public function addAdvisor(
        PointCut|string|array $pointCut,
        AdvisorName|string|array $advisorInfo,
        Closure $advice,
    ): Advisor {
        $normalizedPointCuts = $this->normalizePointCuts($pointCut);
        $resolvedAdvisorInfo = $this->resolveAdvisorInfo($advisorInfo);

        $advisor = new Advisor(
            $resolvedAdvisorInfo['name'],
            $normalizedPointCuts,
            $advice,
        );

        $relation = [];

        if ($resolvedAdvisorInfo['before'] !== null) {
            $relation['before'] = $resolvedAdvisorInfo['before'];
        }

        if ($resolvedAdvisorInfo['after'] !== null) {
            $relation['after'] = $resolvedAdvisorInfo['after'];
        }

        $this->advisorRegistry->put(
            advisor: $advisor,
            relation: $relation !== [] ? $relation : null,
        );

        return $advisor;
    }

    /**
     * 이름 기준으로 advisor를 제거한다.
     */
    public function removeAdvisorByName(AdvisorName|string $advisorName): void
    {
        $name = $advisorName instanceof AdvisorName ? $advisorName->toString() : $advisorName;

        $this->advisorRegistry->removeByName($name);
    }

    /**
     * PointCut 기준으로 연결된 advisor를 모두 제거한다.
     */
    public function removeAdvisorByPointcut(PointCut|string $pointcut): void
    {
        $pointCutStr = $pointcut instanceof PointCut ? $pointcut->toString() : $pointcut;

        $this->advisorRegistry->removeByPointcut($pointCutStr);
    }

    /**
     * 대상 클래스용 프록시를 생성하고 필요하면 alias pointcut을 실제 클래스명에 연결한다.
     *
     * 첫 번째 생성이 실패하면 기존 프록시 파일을 정리한 뒤 한 번 더 재시도한다.
     *
     * @throws Throwable 두 번째 생성 시도까지 실패한 경우
     */
    public function proxy(ClassName|string $targetClass, ?string $alias = null): string
    {
        $targetClassStr = $targetClass instanceof ClassName ? $targetClass->toString() : trim($targetClass);

        if ($alias !== null) {
            $this->advisorRegistry->setAlias($alias, $targetClassStr);
        }

        try {
            // 현재 advisor/alias 상태를 기준으로 대상 클래스의 프록시를 먼저 생성한다.
            $proxyClass = $this->proxyGenerator->generate(
                $targetClassStr,
            );
        } catch (Throwable $throwable) {

            Log::debug('Proxy generation failed. Retrying after cleanup.', [
                'target_class' => $targetClassStr,
                'exception_class' => $throwable::class,
                'exception_message' => $throwable->getMessage(),
            ]);

            $this->clearProxies();

            // 이전 생성 산출물을 정리한 뒤 동일한 대상 클래스로 프록시 생성을 한 번 더 시도한다.
            $proxyClass = $this->proxyGenerator->generate(
                $targetClassStr,
            );
        }

        $this->proxyList[$targetClassStr] = $proxyClass;

        return $proxyClass;
    }

    /**
     * 대상 클래스명과 프록시 클래스명 매핑을 반환한다.
     *
     * @return array<string, string>
     */
    public function getProxyList(): array
    {
        return $this->proxyList;
    }

    /**
     * 생성된 프록시 파일을 정리한다.
     */
    public function clearProxies(): void
    {
        $this->proxyGenerator->clear();
    }

    /**
     * 문자열 또는 PointCut 입력을 값 객체 배열로 통일한다.
     *
     * @param PointCut|string|array<int, PointCut|string> $pointCut
     *
     * @return array<int, PointCut>
     */
    private function normalizePointCuts(PointCut|string|array $pointCut): array
    {
        $pointCuts = is_array($pointCut) ? $pointCut : [$pointCut];

        return array_map(
            static fn (PointCut|string $pc): PointCut => $pc instanceof PointCut ? $pc : PointCut::fromString($pc),
            $pointCuts,
        );
    }

    /**
     * 문자열, 값 객체, 우선순위 배열 입력을 내부 advisor 메타데이터 구조로 정규화한다.
     *
     * @param AdvisorName|string|array<string, string|array{
     *     before?: string|list<string>,
     *     after?: string|list<string>
     * }> $advisorInfo
     * @return array{
     *     name: AdvisorName|string,
     *     before: string|list<string>|null,
     *     after: string|list<string>|null
     * }
     */
    private function resolveAdvisorInfo(AdvisorName|string|array $advisorInfo): array
    {
        if ($advisorInfo instanceof AdvisorName || is_string($advisorInfo)) {
            return [
                'name' => $advisorInfo,
                'before' => null,
                'after' => null,
            ];
        }

        $advisorName = array_key_first($advisorInfo);

        if (! is_string($advisorName) || $advisorName === '') {
            throw new InvalidAdvisorNameException((string) $advisorName);
        }

        $priority = $advisorInfo[$advisorName];

        $beforeAdvisor = $this->resolveBeforeAdvisor($priority);
        $afterAdvisor = $this->resolveAfterAdvisor($priority);

        return [
            'name' => $advisorName,
            'before' => $beforeAdvisor,
            'after' => $afterAdvisor,
        ];
    }

    /**
     * @param string|array{
     *     before?: string|list<string>,
     *     after?: string|list<string>
     * } $priority
     * @return string|list<string>|null
     */
    private function resolveBeforeAdvisor(string|array $priority): string|array|null
    {
        if (is_array($priority)) {
            return $priority['before'] ?? null;
        }

        return $priority;
    }

    /**
     * @param string|array{
     *     before?: string|list<string>,
     *     after?: string|list<string>
     * } $priority
     * @return string|list<string>|null
     */
    private function resolveAfterAdvisor(string|array $priority): string|array|null
    {
        if (is_array($priority) && isset($priority['after'])) {
            return $priority['after'];
        }

        return null;
    }
}
