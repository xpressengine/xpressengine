<?php

/**
 * Interface LoggerInterface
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

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Xpressengine\Log\Models\Log;

/**
 * Interface LoggerInterface
 *
 * 로그 모듈 로거가 준수해야 하는 공통 계약.
 *
 * - 애플리케이션 부팅 시점에 필요한 이벤트/인터셉트 초기화를 노출한다.
 * - 로그 상세 화면에서 사용할 항목별 렌더링 진입점을 제공한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Loggers\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface LoggerInterface
{
    /**
     * 로그 type 필드에 기록할 로거 식별자를 반환한다.
     */
    public static function getLoggerId(): string;

    /**
     * 관리 화면/요약에서 노출할 로거 타이틀을 반환한다.
     */
    public static function getLoggerTitle(): string;

    /**
     * 로거가 필요한 이벤트 리스너/인터셉트를 등록한다.
     */
    public function initLogger(Application $application): void;

    /**
     * 요청 기반 감사 로그 템플릿 파이프라인을 실행한다.
     */
    public function writeRequestLog(Request $request, string $summary): void;

    /**
     * 단일 로그 엔트리의 상세 표현을 렌더링한다.
     */
    public function renderDetail(Log $log): ?string;
}
