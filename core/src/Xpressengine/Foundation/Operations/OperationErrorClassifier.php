<?php

/**
 * Class OperationErrorClassifier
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

use Xpressengine\Doctor\Diagnostics\DoctorReport;

/**
 * Class OperationErrorClassifier
 *
 * 작업 실패 로그와 환경 진단 결과를 사용자 친화적인 에러 카드로 가공한다.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class OperationErrorClassifier
{
    /**
     * 분류 결과 카테고리 식별자.
     * 상위 계층이 문자열 기반 분류값을 의존하지 않고 상수를 통해 참조한다.
     */
    public const string CATEGORY_COMPOSER_DEP = 'composer_dep';

    public const string CATEGORY_COMPOSER_NETWORK = 'composer_network';

    public const string CATEGORY_COMPOSER_AUTH = 'composer_auth';

    public const string CATEGORY_PHP_VERSION = 'php_version';

    public const string CATEGORY_PHP_EXTENSION = 'php_extension';

    public const string CATEGORY_DISK = 'disk';

    public const string CATEGORY_PERMISSION = 'permission';

    public const string CATEGORY_PREFLIGHT = 'preflight';

    public const string CATEGORY_TIMEOUT = 'timeout';

    public const string CATEGORY_UNKNOWN = 'unknown';

    /**
     * 작업 로그 분류 규칙.
     * 순서가 우선순위이며 각 규칙은 self::DETECTION_RULES만 수정하면 확장된다.
     * ponytail: 분기 수를 줄이고 규칙 추가 포인트를 1곳으로 축소해 관리 비용을 낮춘다.
     */
    private const array DETECTION_RULES = [
        [
            'category' => self::CATEGORY_PREFLIGHT,
            'contains_any' => [
                'cache clear fail',
                'preflight failed',
            ],
        ],
        [
            'category' => self::CATEGORY_PHP_VERSION,
            'contains_any' => ['requires php'],
        ],
        [
            'category' => self::CATEGORY_PHP_VERSION,
            'all_contains' => [
                'requires ',
                'composer-plugin',
            ],
        ],
        [
            'category' => self::CATEGORY_PHP_EXTENSION,
            'contains_any' => [
                'requires ext-',
                'the requested php extension',
            ],
        ],
        [
            'category' => self::CATEGORY_COMPOSER_DEP,
            'contains_any' => [
                'your requirements could not be resolved',
                'version conflict',
                'conflicts with',
            ],
        ],
        [
            'category' => self::CATEGORY_COMPOSER_NETWORK,
            'regex' => ['/could not be found in any version|package not found|404 not found/'],
        ],
        [
            'category' => self::CATEGORY_COMPOSER_NETWORK,
            'regex' => ['/curl error 28|curl error 6|operation timed out|failed to connect/'],
        ],
        [
            'category' => self::CATEGORY_COMPOSER_AUTH,
            'regex' => ['/401 unauthorized|invalid credentials|http basic authentication failed/'],
        ],
        [
            'category' => self::CATEGORY_DISK,
            'regex' => ['/no space left|disk full|free disk space/'],
        ],
        [
            'category' => self::CATEGORY_PERMISSION,
            'regex' => ['/permission denied|is not writable|failed to open stream/'],
        ],
        [
            'category' => self::CATEGORY_TIMEOUT,
            'regex' => ['/time limit|max execution time|fatal error.*time/'],
        ],
        [
            'category' => self::CATEGORY_COMPOSER_DEP,
            'contains_any' => ['composer update failed'],
        ],
    ];

    /**
     * 로그 정규화/필터링에서 사용하는 패턴 모음.
     * 로그 파싱 의도를 상수화해 의존 규칙 변경 시 안전하게 수정할 수 있다.
     */
    private const string LOG_TIMESTAMP_PREFIX_PATTERN = '/^\[(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})]/';

    private const string LOG_CHANNEL_PREFIX_PATTERN = '/^(production\.|local\.)/i';

    private const string LOG_CHANNEL_PREFIX_REPLACE_PATTERN = '/^[a-z]+\.[a-z]+: ?/i';

    private const string DOCTOR_SUMMARY_PATTERN = '/^Doctor summary:/i';

    private const string TOP_KEYWORD_PATTERN = '/\b(ERROR|FAIL|FATAL|preflight failed|composer update failed|requires|conflict|timeout|denied|missing|not found)\b/i';

    private const string DOCTOR_TABLE_BORDER_PATTERN = '/^\+[-+]+\+$/';

    private const string DOCTOR_TABLE_HEADER_PATTERN = '/^\|\s*(Status|Check|Detail|Recommendation|OK|WARN|FAIL|SKIP)\b/i';

    /**
     * 화면 노출용 한 줄 요약의 최대 길이.
     * 길이 정책을 상수화해 표시 정책 변경 시 한 곳에서 관리한다.
     */
    private const int TOP_LINE_MAX_LENGTH = 240;

    /**
     * 작업 로그와 Doctor 진단으로 사용자 노출용 에러 정보를 만들어 반환한다.
     *
     * @return array{
     *     category: string,
     *     title: string,
     *     description: string,
     *     recommendation: string,
     *     top_line: string|null,
     *     can_retry: bool,
     *     doctor_checks: array<int, array{
     *         name: string,
     *         status: string,
     *         detail: string,
     *         recommendation: string|null
     *     }>
     *  }
     */
    public function classify(?string $logContents, ?DoctorReport $doctorReport = null): array
    {
        $category = $this->detectCategory($logContents);
        $topLine = $this->extractTopLine($logContents);
        $doctorChecks = $this->filterDoctorFailures($doctorReport);

        $title = $this->resolveTitle($category);
        $description = $this->resolveDescription($category);
        $recommendation = $this->resolveRecommendation($category, $doctorChecks);

        return [
            'category' => $category,
            'title' => $title,
            'description' => $description,
            'recommendation' => $recommendation,
            'top_line' => $topLine,
            'can_retry' => $category !== self::CATEGORY_TIMEOUT,
            'doctor_checks' => $doctorChecks,
        ];
    }

    /**
     * 작업 로그에서 분류 가능한 카테고리를 추출한다.
     */
    private function detectCategory(?string $logContents): string
    {
        if (blank($logContents)) {
            return self::CATEGORY_UNKNOWN;
        }

        $haystack = $this->normalize(
            $logContents,
        );

        foreach (self::DETECTION_RULES as $rule) {
            if ($this->matchesDetectionRule($haystack, $rule)) {
                return $rule['category'];
            }
        }

        return self::CATEGORY_UNKNOWN;
    }

    /**
     * 단일 분류 규칙을 검사해 일치 여부를 반환한다.
     *
     * - all_contains: 규칙 적용에 필수인 문자열이 모두 있어야 함
     * - contains_any/contains: 하나라도 맞으면 규칙 매칭
     * - regex: 하나라도 패턴이 맞으면 규칙 매칭
     * - 위 모든 매칭군이 비어 있으면 항상 false
     */
    private function matchesDetectionRule(string $haystack, array $rule): bool
    {
        // ponytail: 규칙은 (1) 필수 동시 포함 조건, (2) OR 조건(문자열/정규식)으로 평가한다.
        // 어느 매칭군도 없으면 규칙 미적용으로 간주한다.
        foreach ($rule['all_contains'] ?? [] as $needle) {
            if (! str_contains($haystack, (string) $needle)) {
                return false;
            }
        }

        $hasAnyMatcher = false;

        foreach ($rule['contains_any'] ?? [] as $needle) {
            $hasAnyMatcher = true;

            if (str_contains($haystack, (string) $needle)) {
                return true;
            }
        }

        foreach ($rule['contains'] ?? [] as $needle) {
            $hasAnyMatcher = true;

            if (str_contains($haystack, (string) $needle)) {
                return true;
            }
        }

        foreach ($rule['regex'] ?? [] as $pattern) {
            $hasAnyMatcher = true;

            if (preg_match((string) $pattern, $haystack) === 1) {
                return true;
            }
        }

        return ! $hasAnyMatcher;
    }

    /**
     * 카테고리에 대응하는 사용자에게 보여줄 제목을 반환한다.
     */
    private function resolveTitle(string $category): string
    {
        $key = match ($category) {
            self::CATEGORY_COMPOSER_DEP => 'errorTitleComposerDep',
            self::CATEGORY_COMPOSER_NETWORK => 'errorTitleComposerNetwork',
            self::CATEGORY_COMPOSER_AUTH => 'errorTitleComposerAuth',
            self::CATEGORY_PHP_VERSION => 'errorTitlePhpVersion',
            self::CATEGORY_PHP_EXTENSION => 'errorTitlePhpExtension',
            self::CATEGORY_DISK => 'errorTitleDisk',
            self::CATEGORY_PERMISSION => 'errorTitlePermission',
            self::CATEGORY_PREFLIGHT => 'errorTitlePreflight',
            self::CATEGORY_TIMEOUT => 'errorTitleTimeout',
            default => 'errorTitleUnknown',
        };

        return xe_trans('xe::'.$key);
    }

    /**
     * 카테고리에 대응하는 사용자 설명을 반환한다.
     */
    private function resolveDescription(string $category): string
    {
        $key = match ($category) {
            self::CATEGORY_COMPOSER_DEP => 'errorDescComposerDep',
            self::CATEGORY_COMPOSER_NETWORK => 'errorDescComposerNetwork',
            self::CATEGORY_COMPOSER_AUTH => 'errorDescComposerAuth',
            self::CATEGORY_PHP_VERSION => 'errorDescPhpVersion',
            self::CATEGORY_PHP_EXTENSION => 'errorDescPhpExtension',
            self::CATEGORY_DISK => 'errorDescDisk',
            self::CATEGORY_PERMISSION => 'errorDescPermission',
            self::CATEGORY_PREFLIGHT => 'errorDescPreflight',
            self::CATEGORY_TIMEOUT => 'errorDescTimeout',
            default => 'errorDescUnknown',
        };

        return xe_trans('xe::'.$key);
    }

    /**
     * 카테고리와 Doctor 점검 결과를 종합해 권장 조치를 반환한다.
     *
     * @param array<int, array{
     *     name: string,
     *     status: string,
     *     detail: string,
     *     recommendation: string|null
     * }> $doctorChecks
     */
    private function resolveRecommendation(string $category, array $doctorChecks): string
    {
        if ($doctorChecks !== []) {
            $first = $doctorChecks[0];

            if (! empty($first['recommendation'])) {
                return $first['recommendation'];
            }

            if (! empty($first['detail'])) {
                return $first['detail'];
            }
        }

        $key = match ($category) {
            self::CATEGORY_COMPOSER_DEP => 'errorRecComposerDep',
            self::CATEGORY_COMPOSER_NETWORK => 'errorRecComposerNetwork',
            self::CATEGORY_COMPOSER_AUTH => 'errorRecComposerAuth',
            self::CATEGORY_PHP_VERSION => 'errorRecPhpVersion',
            self::CATEGORY_PHP_EXTENSION => 'errorRecPhpExtension',
            self::CATEGORY_DISK => 'errorRecDisk',
            self::CATEGORY_PERMISSION => 'errorRecPermission',
            self::CATEGORY_PREFLIGHT => 'errorRecPreflight',
            self::CATEGORY_TIMEOUT => 'errorRecTimeout',
            default => 'errorRecUnknown',
        };

        return xe_trans('xe::'.$key);
    }

    /**
     * 작업 로그에서 사용자에게 노출하기 가장 의미 있는 한 줄을 추출한다.
     *
     * Doctor 표와 스택트레이스 프레임은 건너뛰고, 실제 예외 메시지나 오류 원인
     * 라인을 우선적으로 골라낸다.
     */
    private function extractTopLine(?string $logContents): ?string
    {
        if ($logContents === null) {
            return null;
        }

        $lines = preg_split('/\r?\n/', $logContents) ?: [];

        $candidates = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            // Doctor preflight 표/구분선 행은 건너뛴다.
            if ($this->isDoctorTableRow($line)) {
                continue;
            }

            // 타임스탬프와 로그 채널 prefix를 제거한다.
            if (preg_match(self::LOG_TIMESTAMP_PREFIX_PATTERN, $line, $matches) === 1) {
                $line = trim(substr($line, strlen($matches[0])));
            }

            if (preg_match(self::LOG_CHANNEL_PREFIX_PATTERN, $line) === 1) {
                $line = preg_replace(self::LOG_CHANNEL_PREFIX_REPLACE_PATTERN, '', $line) ?? $line;
            }

            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            // Doctor preflight 결과 요약 라인은 우선 후보에서 제외한다.
            if (preg_match(self::DOCTOR_SUMMARY_PATTERN, $line) === 1) {
                continue;
            }

            // ERROR/WARNING/FAIL 같은 키워드가 포함된 라인을 우선시한다.
            if (preg_match(self::TOP_KEYWORD_PATTERN, $line) === 1) {
                return $this->truncate($line);
            }

            $candidates[] = $line;
        }

        if ($candidates === []) {
            return null;
        }

        return $this->truncate($candidates[0]);
    }

    /**
     * Doctor preflight 출력 표에서 한 줄이 "메타/구조 행"인지 판별한다.
     *
     * - 진짜 에러 원인 메시지 후보가 아니라면 true로 걸러낸다.
     * - 구분 기준:
     *   - `Doctor summary` 요약 라인
     *   - 표 경계선(+---+...) 행
     *   - 표 헤더 행(| Status | Check | ...)
     *   - 공통 전제: 로그 라인에 `|`가 있어야 표 문맥으로 볼 수 있음
     */
    private function isDoctorTableRow(string $line): bool
    {
        return str_contains($line, '|')
            && (str_contains($line, 'Doctor summary')
                || preg_match(self::DOCTOR_TABLE_BORDER_PATTERN, $line) === 1
                || preg_match(self::DOCTOR_TABLE_HEADER_PATTERN, $line) === 1);
    }

    /**
     * 화면에 노출할 길이로 자르고 말줄임표를 붙인다.
     */
    private function truncate(string $line): string
    {
        if (mb_strlen($line) > self::TOP_LINE_MAX_LENGTH) {
            return mb_substr($line, 0, self::TOP_LINE_MAX_LENGTH).'…';
        }

        return $line;
    }

    /**
     * Doctor 진단에서 실패/경고 상태인 점검만 화면 노출용 형태로 평탄화한다.
     *
     * @return array<int, array{
     *     name: string,
     *     status: string,
     *     detail: string,
     *     recommendation: string|null
     * }>
     */
    private function filterDoctorFailures(?DoctorReport $doctorReport): array
    {
        if (! $doctorReport instanceof DoctorReport) {
            return [];
        }

        $entries = [];

        foreach ($doctorReport->checks() as $doctorCheck) {
            if ($doctorCheck->failed() === false && $doctorCheck->warned() === false) {
                continue;
            }

            $entries[] = [
                'name' => $doctorCheck->name,
                'status' => $doctorCheck->status->value,
                'detail' => $doctorCheck->detail,
                'recommendation' => $doctorCheck->recommendation,
            ];
        }

        return $entries;
    }

    /**
     * 대소문자 무시 검색을 위해 로그를 소문자로 정규화한다.
     */
    private function normalize(string $logContents): string
    {
        return strtolower($logContents);
    }
}
