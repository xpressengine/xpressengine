<?php

/**
 * Class LogMasker
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Support;

/**
 * Class LogMasker
 *
 * 로그·예외 문자열의 민감정보를 마스킹하고 터미널 제어 문자를 제거한다.
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LogMasker
{
    private const string CONTROL_CHARACTERS = <<<'REGEX'
/\x1b\[[0-?]*[ -\/]*[@-~]|[\x00-\x08\x0b-\x1f\x7f]/
REGEX;

    private const string PRIVATE_KEY_BLOCK = <<<'REGEX'
~-----BEGIN [^-]*PRIVATE KEY-----.*?(?:-----END [^-]*PRIVATE KEY-----|$)~s
REGEX;

    // 로그 끝부분만 읽으면 BEGIN 행이 포함되지 않을 수 있다.
    private const string TRUNCATED_PRIVATE_KEY = <<<'REGEX'
~\A.*?-----END [^-]*PRIVATE KEY-----~s
REGEX;

    private const string KEY_MATERIAL_LINE = <<<'REGEX'
~^[A-Za-z0-9+/=]{40,}$~m
REGEX;

    private const string URL_CREDENTIALS = <<<'REGEX'
~([a-z][a-z0-9+.-]*://)[^\s/@]+(?::[^\s/@]*)?@~i
REGEX;

    private const string HTTP_AUTH_CREDENTIALS = <<<'REGEX'
~\b(Bearer|Basic)\s+[A-Za-z0-9+/_.=:-]+~i
REGEX;

    private const string SENSITIVE_HEADERS = <<<'REGEX'
~\b((?:set-)?cookie|authorization|proxy-authorization)\s*:\s*[^\r\n]*~i
REGEX;

    private const string SERVICE_TOKENS = <<<'REGEX'
~\b(?:gh[pousr]_[A-Za-z0-9_]+|github_pat_[A-Za-z0-9_]+|xox[baprs]-[A-Za-z0-9-]+)\b~
REGEX;

    private const string CLI_SECRETS = <<<'REGEX'
~(--[a-z0-9_-]*(?:password|secret|token|key))\s+(?:"[^"]*"|'[^']*'|\S+)~i
REGEX;

    private const string CREDENTIAL_ASSIGNMENTS = <<<'REGEX'
~(
    ["']?
    [a-z0-9_.-]*
    (?:
        password|passwd|secret|token|api[_-]?key|app_key|private_key
        |access_key|db_username|authorization|cookie|credential
    )
    [a-z0-9_.-]*
    ["']?
    \s*[:=]\s*
)
(?:
    "(?:\x5c.|[^"\x5c])*"
    | '(?:\x5c.|[^'\x5c])*'
    | [^\s,;&]+
)
~ix
REGEX;

    public static function mask(string $text): string
    {
        $text = preg_replace(self::CONTROL_CHARACTERS, '', $text);
        $text = preg_replace(self::PRIVATE_KEY_BLOCK, '[REDACTED PRIVATE KEY]', $text);
        $text = preg_replace(self::TRUNCATED_PRIVATE_KEY, '[REDACTED PRIVATE KEY]', $text);
        $text = preg_replace(self::KEY_MATERIAL_LINE, '[REDACTED KEY MATERIAL]', $text);
        $text = preg_replace(self::URL_CREDENTIALS, '$1[REDACTED]@', $text);
        $text = preg_replace(self::HTTP_AUTH_CREDENTIALS, '$1 [REDACTED]', $text);
        $text = preg_replace(self::SENSITIVE_HEADERS, '$1: [REDACTED]', $text);
        $text = preg_replace(self::SERVICE_TOKENS, '[REDACTED]', $text);
        $text = preg_replace(self::CLI_SECRETS, '$1 [REDACTED]', $text);

        return preg_replace(self::CREDENTIAL_ASSIGNMENTS, '$1[REDACTED]', $text);
    }
}
