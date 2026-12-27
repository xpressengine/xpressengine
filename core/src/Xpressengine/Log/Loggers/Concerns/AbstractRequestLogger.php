<?php

/**
 * Class AbstractRequestLogger
 *
 * @category    Log
 * @package     Xpressengine\Log\Loggers\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Loggers\Concerns;

use Illuminate\Http\Request;
use Xpressengine\Log\Actions\WriteLogAction;
use Xpressengine\Log\RequestLogPayload;
use Xpressengine\User\UserInterface;

/**
 * Class AbstractRequestLogger
 *
 * 관리자 요청 로그 템플릿 파이프라인을 제공하는 공통 베이스 클래스.
 *
 * @category    Log
 * @package     Xpressengine\Log\Loggers\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractRequestLogger implements LoggerInterface
{
    /**
     * parameters 문자열 크기 절삭 기준선(바이트)이다.
     *
     * 저장 전 payload 방어 규칙이므로 서브클래스 확장점이 아니라 이 클래스 내부 정책으로 고정한다.
     */
    private const int PARAMETER_TRUNCATION_LIMIT = 65_535;

    /**
     * 마스킹 시 기본 대체 문자열.
     */
    protected const string DEFAULT_MASK_VALUE = '[REDACTED]';

    /**
     * 요청 파라미터 중 마스킹 대상으로 간주할 기본 키 목록.
     *
     * @var array<int, string>
     */
    protected const array DEFAULT_MASK_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'api_token',
        'secret',
        'client_secret',
        'authorization',
    ];

    /**
     * 로거별로 추가로 마스킹할 키 목록이다.
     *
     * @var array<int, string>
     */
    protected array $maskKeys = [];

    /**
     * 마스킹 시 사용할 표기 문자열이다.
     */
    protected string $maskValue = self::DEFAULT_MASK_VALUE;

    /**
     * 로그 저장 Action을 주입한다.
     */
    public function __construct(
        protected WriteLogAction $writeLogAction,
    ) {
    }

    /**
     * 요청 로그 기록의 표준 템플릿 메서드.
     *
     * [Template Method]
     * - 관리자 접근 제약 검사
     * - RequestLogPayload 생성
     * - RequestLogPayload 마스킹
     * - 배열 정규화 후 라우트 컨텍스트 데이터 적용
     * - appendMetadata 훅으로 도메인 메타 병합
     * - 저장
     */
    final public function writeRequestLog(Request $request, string $summary): void
    {
        // 관리자 요청이 아니거나 요약 문구가 비어 있으면 감사 로그 대상이 아니므로 즉시 종료한다.
        if (! $this->canWriteRequestLog($request, $summary)) {
            return;
        }

        $this->persistRequestLog($request, $summary);
    }

    final protected function persistRequestLog(Request $request, string $summary, ?UserInterface $actor = null): void
    {
        $this->writeLogAction->execute(
            $this->preparePayload($request, $summary, $actor),
            $request,
        );
    }

    /**
     * 요청 로그 기록 가능 여부를 판단하는 훅.
     */
    protected function canWriteRequestLog(Request $request, string $summary): bool
    {
        $user = $request->user();

        if (! $user instanceof UserInterface) {
            return false;
        }

        return (bool) $user->isManager() && $summary !== '';
    }

    /**
     * 기본 payload에 로그 도메인 메타 필드를 병합한다.
     *
     * [Refactoring Note]
     * - 현재 기본 구현은 no-op(원본 payload 반환)이다.
     * - 로그 타입별 메타 병합 정책(type/summary/target_id/data)이 구체화되면,
     *   해당 로거에서 이 메서드를 오버라이드하거나 공통 정책으로 승격하는 리팩토링이 필요하다.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    protected function appendMetadata(Request $request, array $payload, string $summary): array
    {
        // 이 훅에는 로그 타입별 보조 메타를 넣는 흐름을 상상한다.
        // 예: summary를 더 세분화한 표시 문구, 감사 대상의 부가 식별자, 화면 렌더링용 data 확장, 운영/분석용 context 병합.
        // 기본 구현은 "아무 것도 추가하지 않는다"를 명시하기 위해 원본 payload를 그대로 반환한다.
        return $payload;
    }

    /**
     * 로그 타입별 대상 식별자를 계산한다.
     *
     * [Refactoring Note]
     * - 기본 구현은 대상 식별자가 없는 케이스를 위한 빈 문자열 반환이다.
     * - 도메인별 대상 식별 규칙이 생기면 구체 로거에서 오버라이드해야 한다.
     */
    protected function resolveTargetId(Request $request): string
    {
        // 이 훅에는 로그가 가리키는 대상의 주 식별자를 넣는 흐름을 상상한다.
        // 예: 수정/삭제 대상의 id, 회원/문서/댓글 같은 엔티티 키, 단건 또는 복수 대상의 정규화된 식별자.
        // 기본 구현은 "이 로그는 별도 대상이 없다"를 명시하기 위해 빈 문자열을 반환한다.
        return '';
    }

    /**
     * 요청 로그 저장용 최종 payload를 조립한다.
     *
     * @return array<string, mixed>
     */
    private function preparePayload(
        Request $request,
        string $summary,
        ?UserInterface $actor = null,
    ): array {
        $keys = array_fill_keys(
            [...self::DEFAULT_MASK_KEYS, ...array_map(strtolower(...), $this->maskKeys)],
            true,
        );
        $requestPayload = RequestLogPayload::fromRequest($request, $actor);
        $maskedPayload = $requestPayload->withParameters(
            $this->maskParameters($requestPayload->parameters, $keys),
        );
        $payload = $this->truncateParameters($maskedPayload)->toArray();

        $query = $request->query();

        if ($query !== [] && (isset($query['_token']) || $this->maskParameters(
            $query,
            $keys,
        ) !== $query)) {
            $payload['url'] = $request->url();
        }

        $payload['type'] = $this::getLoggerId();
        $payload['summary'] = $summary;
        $payload['target_id'] = $this->resolveTargetId($request);

        $payload = $this->appendRouteContext(
            $request,
            $payload,
        );

        return $this->appendMetadata(
            $request,
            $payload,
            $summary,
        );
    }

    /**
     * 대용량 parameters 입력을 절삭해 저장소 부하를 방어한다.
     */
    private function truncateParameters(RequestLogPayload $requestLogPayload): RequestLogPayload
    {
        $parameters = $requestLogPayload->parameters;
        $jsonLength = $this->parameterJsonLength($parameters);

        if ($jsonLength !== null && $jsonLength <= self::PARAMETER_TRUNCATION_LIMIT) {
            return $requestLogPayload;
        }

        $message = $jsonLength === null
            ? 'Payload truncated because parameters could not be encoded safely.'
            : 'Payload truncated due to excessive size ('.$jsonLength.' bytes).';

        $truncatedParameters = [
            '__system_truncated__' => true,
            '__message__' => $message,
            'parameter_count' => count($parameters),
            'retained_keys' => [],
        ];

        $truncatedParameters['retained_keys'] = $this->fitRetainedKeys(
            $truncatedParameters,
            array_keys($parameters),
        );

        // 원본 parameters는 버리고, 절삭 사실과 일부 키 정보만 남겨 저장소 부하를 막는다.
        return $requestLogPayload->withParameters($truncatedParameters);
    }

    /**
     * parameters 배열을 JSON으로 직렬화했을 때의 길이를 계산한다.
     */
    private function parameterJsonLength(array $parameters): ?int
    {
        $json = json_encode($parameters);

        if ($json === false) {
            return null;
        }

        return strlen($json);
    }

    /**
     * 절삭 메타데이터가 한도 안에 들어오도록 retained_keys 개수를 조정한다.
     *
     * @param array<string, mixed> $truncatedParameters
     * @param array<int, int|string> $keys
     *
     * @return array<int, int|string>
     */
    private function fitRetainedKeys(array $truncatedParameters, array $keys): array
    {
        $lowerBound = 0;
        $upperBound = count($keys);

        while ($lowerBound < $upperBound) {
            $candidateSize = intdiv($lowerBound + $upperBound + 1, 2);
            $candidate = $truncatedParameters;
            $candidate['retained_keys'] = array_slice($keys, 0, $candidateSize);

            $jsonLength = $this->parameterJsonLength($candidate);

            if ($jsonLength !== null && $jsonLength <= self::PARAMETER_TRUNCATION_LIMIT) {
                $lowerBound = $candidateSize;

                continue;
            }

            $upperBound = $candidateSize - 1;
        }

        return array_slice($keys, 0, $lowerBound);
    }

    /**
     * payload의 `data` 블록에 라우트 컨텍스트를 병합한다.
     *
     * - `data`가 배열이 아니면 빈 배열로 정규화한다.
     * - 현재 라우트 이름을 `data.route`로 기록한다.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function appendRouteContext(Request $request, array $payload): array
    {
        $data = $payload['data'] ?? [];

        if (! is_array($data)) {
            $data = [];
        }

        $data['route'] = $request->route()?->getName();
        $payload['data'] = $data;

        return $payload;
    }

    /**
     * 요청 파라미터를 재귀 순회하며 마스크 키를 처리한다.
     */
    private function maskParameters(array $parameters, array $keys): array
    {
        foreach ($parameters as $key => $value) {
            if (is_string($key) && isset($keys[strtolower($key)])) {
                $parameters[$key] = $this->maskValue;
            } elseif (is_array($value)) {
                $parameters[$key] = $this->maskParameters($value, $keys);
            }
        }

        return $parameters;
    }
}
