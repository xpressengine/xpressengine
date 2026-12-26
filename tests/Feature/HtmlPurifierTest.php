<?php

namespace Tests\Feature;

use Tests\TestCase;
use Xpressengine\Support\Purifier;

final class HtmlPurifierTest extends TestCase
{
    public function test_editor_markup_preserves_text_and_links_but_removes_scripts_and_event_handlers(): void
    {
        $html = (new Purifier())->purify(<<<'HTML'
            <p><strong>게시글</strong> &amp; 댓글</p>
            <a href="https://example.org/" onclick="return false">링크</a>
            <script>discarded()</script>
            HTML
        );

        $this->assertStringContainsString('<strong>게시글</strong> &amp; 댓글', $html);
        $this->assertStringContainsString('href="https://example.org/"', $html);
        $this->assertStringContainsString('>링크</a>', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('discarded()', $html);
    }
}
