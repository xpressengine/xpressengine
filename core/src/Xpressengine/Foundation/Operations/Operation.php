<?php

/**
 * Class Operation
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation\Operations;

use Carbon\Carbon;

/**
 * Class Operation
 *
 * XE 작업 상태의 공통 전이와 시간 정보를 보관한다.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class Operation
{
    /**
     * 작업이 아직 실행 대기 중인 상태이다.
     */
    public const string STATUS_READY = 'ready';

    /**
     * 작업이 현재 실행 중인 상태이다.
     */
    public const string STATUS_RUNNING = 'running';

    /**
     * 작업이 성공적으로 완료된 상태이다.
     */
    public const string STATUS_SUCCEED = 'succeed';

    /**
     * 작업이 실패로 종료된 상태이다.
     */
    public const string STATUS_FAILED = 'failed';

    /**
     * 작업 제한 시간이 지나 만료된 상태이다.
     */
    public const string STATUS_EXPIRED = 'expired';

    /**
     * 작업 상태 데이터 배열로 Operation 인스턴스를 생성한다.
     *
     * @param array<string, mixed> $operationPayload 작업 상태 데이터
     */
    public function __construct(protected array $operationPayload)
    {
    }

    /**
     * 작업 종료 시 발생한 예외 코드를 기록한다.
     *
     * @return $this
     */
    public function errorCode(int $code): static
    {
        $this->operationPayload['error_code'] = $code;

        return $this;
    }

    /**
     * 저장된 예외 코드를 반환한다.
     */
    public function getErrorCode(): ?int
    {
        $value = $this->operationPayload['error_code'] ?? null;

        return is_int($value) ? $value : null;
    }

    /**
     * 작업 종료 시 발생한 예외의 첫 줄 메시지를 기록한다.
     *
     * @return $this
     */
    public function errorMessage(?string $message): static
    {
        $this->operationPayload['error_message'] = $message;

        return $this;
    }

    /**
     * 저장된 예외 메시지를 반환한다.
     */
    public function getErrorMessage(): ?string
    {
        return $this->getStringField(
            key: 'error_message',
        );
    }

    /**
     * 작업 상태를 실행 대기로 변경한다.
     *
     * @return $this
     */
    public function ready(): static
    {
        $this->operationPayload['status'] = static::STATUS_READY;

        return $this;
    }

    /**
     * 작업이 실행 대기 상태인지 확인한다.
     */
    public function isReady(): bool
    {
        return $this->getStatus() === static::STATUS_READY;
    }

    /**
     * 작업 상태를 실행 중으로 변경한다.
     *
     * @return $this
     */
    public function running(): static
    {
        $this->operationPayload['status'] = static::STATUS_RUNNING;

        return $this;
    }

    /**
     * 작업이 실행 중 상태인지 확인한다.
     */
    public function isRunning(): bool
    {
        return $this->getStatus() === static::STATUS_RUNNING;
    }

    /**
     * 작업 실행 시작 시각을 기록한다.
     *
     * @return $this
     */
    public function startedAt(?string $datetime): static
    {
        $this->operationPayload['started_at'] = $datetime;

        return $this;
    }

    /**
     * 작업 상태를 성공으로 변경한다.
     *
     * @return $this
     */
    public function succeed(): static
    {
        $this->operationPayload['status'] = static::STATUS_SUCCEED;

        return $this;
    }

    /**
     * 작업이 성공 상태인지 확인한다.
     *
     * @noinspection PhpUnused
     */
    public function isSucceed(): bool
    {
        return $this->getStatus() === static::STATUS_SUCCEED;
    }

    /**
     * 작업 상태를 실패로 변경한다.
     *
     * @return $this
     */
    public function failed(): static
    {
        $this->operationPayload['status'] = static::STATUS_FAILED;

        return $this;
    }

    /**
     * 작업이 실패 상태인지 확인한다.
     *
     * @noinspection PhpUnused
     */
    public function isFailed(): bool
    {
        return $this->getStatus() === static::STATUS_FAILED;
    }

    /**
     * 작업 상태를 만료로 변경한다.
     *
     * @return $this
     */
    public function expired(): static
    {
        $this->operationPayload['status'] = static::STATUS_EXPIRED;

        return $this;
    }

    /**
     * 작업이 만료 상태인지 확인한다.
     */
    public function isExpired(): bool
    {
        return $this->getStatus() === static::STATUS_EXPIRED;
    }

    /**
     * 작업 만료 시각이 현재 시각보다 과거인지 확인한다.
     *
     * expires_at이 명시되지 않은 경우 started_at + maxMinutes 기준으로 안전망을 적용한다.
     * 둘 다 없으면 in_progress로 간주하여 만료 처리하지 않는다.
     */
    public function hasTimedOut(): bool
    {
        $expiresAt = $this->getStringField(
            key: 'expires_at',
        );

        if ($expiresAt !== null && $expiresAt !== '') {
            return Carbon::parse($expiresAt)->isPast();
        }

        $startedAt = $this->getStringField(
            key: 'started_at',
        );

        if ($startedAt !== null && $startedAt !== '') {
            $maxMinutes = $this->resolveOperationMaxMinutes();

            return Carbon::parse($startedAt)->addMinutes($maxMinutes)->isPast();
        }

        return false;
    }

    /**
     * 기존 동적 호출 호환성을 위해 hasTimedOut()으로 위임한다.
     *
     * @noinspection PhpUnused
     */
    public function timeover(): bool
    {
        return $this->hasTimedOut();
    }

    /**
     * 작업이 대기 또는 실행 중 상태인지 확인한다.
     */
    public function isInProgress(): bool
    {
        return $this->isReady() || $this->isRunning();
    }

    /**
     * 작업 로그 파일 경로를 설정한다.
     *
     * @param string $path 로그 파일 경로
     *
     * @return $this
     */
    public function log(string $path): static
    {
        $this->operationPayload['log'] = $path;

        return $this;
    }

    /**
     * 작업 로그 파일 경로를 반환한다.
     *
     * @noinspection PhpUnused
     */
    public function getLogFile(): ?string
    {
        return $this->getStringField(
            key: 'log',
        );
    }

    /**
     * 작업 만료 시각을 설정한다.
     *
     * @param string|null $datetime 만료 시각
     *
     * @return $this
     */
    public function expiresAt(?string $datetime): static
    {
        $this->operationPayload['expires_at'] = $datetime;

        return $this;
    }

    /**
     * 작업 완료 시각을 설정한다.
     *
     * @param string|null $datetime 완료 시각
     *
     * @return $this
     */
    public function completedAt(?string $datetime): static
    {
        $this->operationPayload['completed_at'] = $datetime;

        return $this;
    }

    /**
     * 작업 완료 시각을 반환한다.
     *
     * @noinspection PhpUnused
     */
    public function getCompletedAt(): ?string
    {
        return $this->getStringField(
            key: 'completed_at',
        );
    }

    /**
     * 현재 작업 상태를 반환한다.
     */
    public function getStatus(): ?string
    {
        return $this->getStringField(
            key: 'status',
        );
    }

    /**
     * 작업 상태 데이터를 배열로 반환한다.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->operationPayload;
    }

    public function execution(array $process)
    {
        $this->operationPayload['process'] = $process;
        $this->operationPayload['started_at'] = Carbon::now()->toDateTimeString();

        return $this;
    }

    public function lastError(?string $message)
    {
        $this->operationPayload['last_error'] = $message;

        return $this;
    }

    public function recoveredAt(string $datetime)
    {
        $this->operationPayload['recovered_at'] = $datetime;

        return $this;
    }

    public function resetExecution()
    {
        unset(
            $this->operationPayload['process'],
            $this->operationPayload['started_at'],
            $this->operationPayload['recovered_at'],
            $this->operationPayload['log'],
            $this->operationPayload['error_code'],
            $this->operationPayload['error_message'],
        );
        $this->operationPayload['last_error'] = null;

        return $this;
    }

    protected function getStringField(string $key): ?string
    {
        $value = $this->operationPayload[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getArrayField(string $key): array
    {
        $value = $this->operationPayload[$key] ?? null;

        return is_array($value) ? $value : [];
    }

    /**
     * 작업 만료 안전망에 사용할 기본 작업 시간(분)을 반환한다.
     */
    private function resolveOperationMaxMinutes(): int
    {
        $configured = app()->bound('config') ? (int) config(
            'xe.plugin.operation.max_minutes',
            30,
        ) : 30;

        return $configured > 0 ? $configured : 30;
    }
}
