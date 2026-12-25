<?php

/**
 * Class DoctorReport
 *
 * @category    Doctor
 * @package     Xpressengine\Doctor\Diagnostics
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Doctor\Diagnostics;

/**
 * Class DoctorReport
 *
 * Doctor 점검 결과 묶음과 CLI/API 출력용 파생 값을 제공한다.
 *
 * - 개별 점검 결과를 보관하고 상태별 요약을 계산한다.
 * - Command 계층이 진단 배열 구조를 직접 순회하지 않도록 출력 계약을 고정한다.
 *
 * @category    Doctor
 * @package     Xpressengine\Doctor\Diagnostics
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class DoctorReport
{
    /**
     * @param array<int, DoctorCheck> $checks
     */
    public function __construct(
        private array $checks,
    ) {
    }

    /**
     * Command 출력 계층이 사용할 원본 점검 결과 목록을 반환한다.
     *
     * @return array<int, DoctorCheck>
     */
    public function checks(): array
    {
        return $this->checks;
    }

    /**
     * 점검 실패 항목이 하나라도 있는지 확인해 종료 코드 결정을 돕는다.
     */
    public function hasErrors(): bool
    {
        foreach ($this->checks as $check) {
            if ($check->failed()) {
                return true;
            }
        }

        return false;
    }

    /**
     * 경고 항목 존재 여부를 반환해 선택적 실패 정책(`--fail-on-warning`)에 사용한다.
     */
    public function hasWarnings(): bool
    {
        foreach ($this->checks as $check) {
            if ($check->warned()) {
                return true;
            }
        }

        return false;
    }

    /**
     * 상태별 집계를 계산해 CLI와 JSON 출력이 동일한 요약 값을 공유하게 한다.
     *
     * @return array{
     *     ok: int,
     *     warning: int,
     *     error: int,
     *     skipped: int
     * }
     */
    public function summary(): array
    {
        $summary = [
            DoctorStatus::Ok->value => 0,
            DoctorStatus::Warning->value => 0,
            DoctorStatus::Error->value => 0,
            DoctorStatus::Skipped->value => 0,
        ];

        foreach ($this->checks as $check) {
            $summary[$check->status->value]++;
        }

        return $summary;
    }

    /**
     * 외부 출력 계약을 위한 직렬화 형태를 제공한다.
     *
     * @return array{
     *     summary: array{
     *         ok: int,
     *         warning: int,
     *         error: int,
     *         skipped: int
     *     },
     *     checks: array<int, array{
     *         name: string,
     *         status: string,
     *         detail: string,
     *         recommendation: string|null,
     *         context: array<string, mixed>
     *     }>
     * }
     */
    public function toArray(): array
    {
        return [
            'summary' => $this->summary(),
            'checks' => array_map(
                static fn (DoctorCheck $doctorCheck): array => $doctorCheck->toArray(),
                $this->checks,
            ),
        ];
    }
}
