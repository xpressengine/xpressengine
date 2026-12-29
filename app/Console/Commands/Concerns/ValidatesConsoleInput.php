<?php

/**
 * Trait ValidatesConsoleInput
 *
 * @category    Console
 * @package     App\Console\Commands\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Concerns;

use RuntimeException;

/**
 * Trait ValidatesConsoleInput
 *
 * Artisan 명령에서 재사용 가능한 콘솔 입력 검증 규칙을 제공한다.
 *
 * @category    Console
 * @package     App\Console\Commands\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ValidatesConsoleInput
{
    public static function normalizeSiteUrl(string $url): ?string
    {
        $url = trim($url);

        if (! str_contains($url, '://')) {
            $url = 'http://'.(str_starts_with($url, '//') ? substr($url, 2) : $url);
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme']);

        if (
            ! in_array($scheme, [
                'http',
                'https',
            ], true)
            || isset($parts['user'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || ($parts['port'] ?? null) === 0
        ) {
            return null;
        }

        // Match the host and installation path used by Request::getHttpHost() and getBasePath().
        $host = strtolower($parts['host']);

        if (isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80)) {
            $host .= ':'.$parts['port'];
        }

        return $scheme.'://'.$host.rtrim($parts['path'] ?? '', '/');
    }

    /**
     * 필수 콘솔 입력값이 비어 있지 않은지 검증합니다.
     */
    protected function validateRequiredInput(mixed $value, string $label): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            throw new RuntimeException("{$label} is required.");
        }

        return $value;
    }

    /**
     * URL 입력값을 정규화하고 URL 형식을 검증합니다.
     */
    protected function validateUrlInput(mixed $url): string
    {
        $url = trim((string) $url);

        if (! str_contains($url, '://')) {
            $url = 'https://'.ltrim($url, '/');
        }

        $url = self::normalizeSiteUrl($url);

        if ($url === null) {
            throw new RuntimeException('Invalid URL Format.');
        }

        return $url;
    }

    /**
     * chmod에 전달할 디렉터리 권한 값 형식을 검증합니다.
     */
    protected function validateDirectoryPermission(mixed $permission): string
    {
        $permission = trim((string) $permission);

        if (! preg_match('/\A0?[0-7]{3}\z/D', $permission)) {
            throw new RuntimeException(
                'Directory permission must be an octal value such as 707 or 0707.',
            );
        }

        return $permission;
    }

    /**
     * 데이터베이스 포트가 비어 있거나 유효한 TCP 포트 범위인지 검증합니다.
     */
    protected function validateDatabasePort(mixed $port): string
    {
        $port = trim((string) $port);

        if ($port === '') {
            return '';
        }

        if (
            ! ctype_digit($port)
            || (int) $port < 1
            || (int) $port > 65_535
        ) {
            throw new RuntimeException('Database port must be between 1 and 65535.');
        }

        return $port;
    }

    /**
     * PHP가 지원하는 타임존 식별자인지 검증합니다.
     */
    protected function validateTimezone(mixed $timezone): string
    {
        $timezone = $this->validateRequiredInput($timezone, 'Timezone');

        if (! in_array($timezone, timezone_identifiers_list(), true)) {
            throw new RuntimeException('Inputted timezone do not exist.');
        }

        return $timezone;
    }

    /**
     * 콘솔 입력 locale 값이 허용 목록에 포함되는지 검증합니다.
     *
     * @param array<int, string> $allowedLocales 허용 locale 목록
     */
    protected function validateLocale(mixed $locale, array $allowedLocales): string
    {
        $locale = $this->validateRequiredInput($locale, 'Locale');

        if (! in_array($locale, $allowedLocales, true)) {
            throw new RuntimeException('Locale must be '.implode(' or ', $allowedLocales).'.');
        }

        return $locale;
    }
}
