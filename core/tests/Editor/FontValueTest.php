<?php

namespace Xpressengine\Tests\Editor;

use PHPUnit\Framework\TestCase;
use Xpressengine\Editor\Values\FontFamily;
use Xpressengine\Editor\Values\FontSize;

class FontValueTest extends TestCase
{
    public function testFamilyNamesKeepUnicodeAndRejectCssOrHtmlBreakouts(): void
    {
        $this->assertSame('"Noto Sans KR", "맑은 고딕", serif', (string) FontFamily::fromMixed(['Noto Sans KR', '맑은 고딕', 'serif', '</style><script>alert(1)</script>', 'x; color:red']));
        $this->assertNull(FontFamily::fromMixed('url(javascript:alert(1))'));
    }

    public function testSizeAcceptsCssLengthsAndKeywordsWithoutDeclarationsOrMarkup(): void
    {
        foreach (['0', '12px', '1.25rem', '100%', 'inherit', 'smaller'] as $size) {
            $this->assertSame($size, (string) FontSize::fromMixed($size));
        }
        foreach (['12px; color:red', '</style><script>alert(1)</script>', 'expression(alert(1))', [], null] as $size) {
            $this->assertNull(FontSize::fromMixed($size));
        }
    }
}
