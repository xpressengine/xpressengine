<?php

namespace Tests\Feature;

use App\Skins\Widget\HtmlWidgetSkin;
use App\Widgets\HtmlWidget;
use Tests\TestCase;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Presenters\BootstrapPresenter;

class HtmlWidgetTest extends TestCase
{
    public function testGuestAndAdminSeeSanitizedHtmlInWidgetBoxes(): void
    {
        $widget = [
            '@attributes' => ['id' => HtmlWidget::getId(), 'skin-id' => HtmlWidgetSkin::getId()],
            'content' => '<strong>QA987</strong><em>café</em>'
                .'<script>alert(1)</script><a href="javascript:alert(2)" onclick="alert(3)">link</a>',
        ];
        $column = ['grid' => ['md' => 12], 'widgets' => [$widget]];
        $code = (new BootstrapPresenter([['cols' => [$column]]]))->render();

        $this->assertSanitizedWidget($code);

        $admin = new User;
        $admin->rating = Rating::SUPER;
        $this->actingAs($admin);
        $this->assertSanitizedWidget($code);
    }

    private function assertSanitizedWidget(string $code): void
    {
        $html = app('xe.widget.parser')->parseXml($code);

        $this->assertStringContainsString('<strong>QA987</strong>', $html);
        $this->assertStringContainsString('<em>café</em>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onclick', $html);
    }
}
