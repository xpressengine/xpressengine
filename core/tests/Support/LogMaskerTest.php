<?php

/**
 * Class LogMaskerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Support\LogMasker;

/**
 * Class LogMaskerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LogMaskerTest extends TestCase
{
    #[DataProvider('redactionCases')]
    public function test_masks_sensitive_text_without_discarding_public_output(
        string $input,
        string $expected,
    ): void {
        self::assertSame($expected, LogMasker::mask($input));
    }

    public static function redactionCases(): iterable
    {
        yield 'ANSI escapes within a credential label' => [
            "to\x1b[31mken\x1b[0m=fixture-token status=retry",
            'token=[REDACTED] status=retry',
        ];

        yield 'partial private key from a log tail' => [
            "partial-key-fixture\n-----END PRIVATE KEY-----\nBuild finished.",
            "[REDACTED PRIVATE KEY]\nBuild finished.",
        ];

        yield 'URL credentials without removing host or path' => [
            'Retrying https://fixture-user:fixture-pass@example.test/catalog',
            'Retrying https://[REDACTED]@example.test/catalog',
        ];

        yield 'sensitive headers stop at the normalized line boundary' => [
            "Authorization: Bearer fixture-auth\r\nX-Request-ID: public-123\r\n",
            "Authorization: [REDACTED]\nX-Request-ID: public-123\n",
        ];
    }
}
