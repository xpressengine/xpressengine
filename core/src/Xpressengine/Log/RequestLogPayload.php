<?php

/**
 * Class RequestLogPayload
 *
 * @category    Log
 * @package     Xpressengine\Log
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log;

use Illuminate\Http\Request;
use Stringable;
use Xpressengine\User\UserInterface;

/**
 * HTTP Request에서 직접 추출 가능한 로그 기본 페이로드를 표현한다.
 */
final readonly class RequestLogPayload
{
    /**
     * 외부 직접 생성을 막고 named constructor를 통해서만 생성한다.
     */
    private function __construct(
        public ?string $userId,
        public string $method,
        public string $url,
        public array $parameters,
        public ?string $ipAddress,
    ) {
    }

    /**
     * 요청 객체에서 기본 로그 페이로드를 생성한다.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            userId: self::resolveUserId($request),
            method: $request->method(),
            url: $request->fullUrl(),
            parameters: self::resolveRequestParameters($request),
            ipAddress: self::stringOrNull($request->ip()),
        );
    }

    /**
     * 저장소 계층에서 사용하는 키 스키마로 변환한다.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'method' => $this->method,
            'url' => $this->url,
            'parameters' => $this->parameters,
            'ipaddress' => $this->ipAddress,
        ];
    }

    /**
     * 파라미터를 교체한 새 요청 페이로드를 반환한다.
     */
    public function withParameters(array $parameters): self
    {
        return new self(
            userId: $this->userId,
            method: $this->method,
            url: $this->url,
            parameters: $parameters,
            ipAddress: $this->ipAddress,
        );
    }

    /**
     * Request 사용자에서 nullable 문자열 userId를 해석한다.
     */
    private static function resolveUserId(Request $request): ?string
    {
        $user = $request->user();

        if (! $user instanceof UserInterface) {
            return null;
        }

        return self::stringOrNull($user->getId());
    }

    /**
     * 요청 파라미터 원본을 로그 저장용 스키마로 정규화한다.
     */
    private static function resolveRequestParameters(Request $request): array
    {
        return $request->except('_method', '_token');
    }

    /**
     * 문자열/문자열화 가능한 값을 nullable 문자열로 정규화한다.
     */
    private static function stringOrNull(mixed $value): ?string
    {
        if (! is_scalar($value) && ! $value instanceof Stringable) {
            return null;
        }

        $normalized = (string) $value;

        return $normalized === '' ? null : $normalized;
    }
}
