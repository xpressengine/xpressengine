<?php

/**
 * Class DoctorCheck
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
 * Class DoctorCheck
 *
 * 단일 Doctor 점검 항목의 판정과 사용자에게 보여줄 복구 단서를 담는다.
 *
 * - 점검 이름, 상태, 상세 메시지, 권장 조치를 하나의 불변 값으로 전달한다.
 * - JSON 출력에서 사용할 공개 배열 구조를 한 곳에 고정한다.
 *
 * @category    Doctor
 * @package     Xpressengine\Doctor\Diagnostics
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class DoctorCheck
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $name,
        public DoctorStatus $status,
        public string $detail,
        public ?string $recommendation = null,
        public array $context = [],
    ) {
    }

    public function failed(): bool
    {
        return $this->status === DoctorStatus::Error;
    }

    /**
     * 종료 코드를 경고 기준으로 올릴지 판단할 때 사용하는 상태 질의이다.
     */
    public function warned(): bool
    {
        return $this->status === DoctorStatus::Warning;
    }

    /**
     * Command와 테스트가 공유하는 JSON 출력 계약을 안정적으로 유지한다.
     *
     * @return array{
     *     name: string,
     *     status: string,
     *     detail: string,
     *     recommendation: string|null,
     *     context: array<string, mixed>
     * }
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'status' => $this->status->value,
            'detail' => $this->detail,
            'recommendation' => $this->recommendation,
            'context' => $this->context,
        ];
    }
}
