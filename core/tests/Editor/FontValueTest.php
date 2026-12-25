<?php

/**
 * Class FontValueTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Editor;

use PHPUnit\Framework\TestCase;
use Xpressengine\Editor\Values\FontFamily;
use Xpressengine\Editor\Values\FontSize;

/**
 * Class FontValueTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FontValueTest extends TestCase
{
    public function test_family_preserves_unicode_and_rejects_css_html_injection(): void
    {
        $this->assertSame(
            '"Noto Sans KR", "맑은 고딕", serif',
            (string) FontFamily::fromMixed([
                'Noto Sans KR',
                '맑은 고딕',
                'serif',
                '</style><script>alert(1)</script>',
                'x; color:red',
            ]),
        );
        $this->assertNull(FontFamily::fromMixed('url(javascript:alert(1))'));
    }

    public function test_size_accepts_lengths_and_keywords_rejects_injection(): void
    {
        foreach ([
            '0',
            '12px',
            '1.25rem',
            '100%',
            'inherit',
            'smaller',
        ] as $size) {
            $this->assertSame($size, (string) FontSize::fromMixed($size));
        }

        foreach ([
            '12px; color:red',
            '</style><script>alert(1)</script>',
            'expression(alert(1))',
            [],
            null,
        ] as $size) {
            $this->assertNull(FontSize::fromMixed($size));
        }
    }
}
