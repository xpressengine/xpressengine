<?php

/**
 * Class HtmlWidgetTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Tests\TestCase;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Components\Widgets\HtmlWidget;
use Xpressengine\Widget\Components\WidgetSkins\HtmlWidgetSkin;
use Xpressengine\Widget\Presenters\BootstrapPresenter;
use Xpressengine\Widget\WidgetHandler;
use Xpressengine\Widget\WidgetParser;

/**
 * Class HtmlWidgetTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HtmlWidgetTest extends TestCase
{
    public function test_html_round_trips_via_widget_and_ui_object(): void
    {
        $id = HtmlWidget::getId();
        $skin = HtmlWidgetSkin::getId();
        $content = '<strong>한글 &amp; café</strong><script>unsafe()</script>';
        $handler = app(WidgetHandler::class);

        $code = $handler->generateCode(
            $id,
            [
                '@id' => $id,
                '@skin-id' => $skin,
                'content' => $content,
            ],
        );

        $html = app(WidgetParser::class)->parseXml($code);

        $direct = uio(
            'widgetRender',
            [
                'id' => $id,
                'skin-id' => $skin,
                'title' => 'Title',
                'content' => $content,
            ],
        );

        foreach ([$html, (string) $direct] as $rendered) {
            $this->assertStringContainsString('<strong>한글 &amp; café</strong>', $rendered);
            $this->assertStringNotContainsString('unsafe()', $rendered);
        }
    }

    public function test_guest_and_admin_see_sanitized_widget_html(): void
    {
        $widget = [
            '@attributes' => [
                'id' => HtmlWidget::getId(),
                'skin-id' => HtmlWidgetSkin::getId(),
            ],
            'content' => '<strong>QA987</strong><em>café</em>'
                .'<script>alert(1)</script><a href="javascript:alert(2)" onclick="alert(3)">link</a>',
        ];

        $column = [
            'grid' => [
                'md' => 12,
            ],
            'widgets' => [
                $widget,
            ],
        ];

        $code = (new BootstrapPresenter([
            [
                'cols' => [
                    $column,
                ],
            ],
        ]))->render();

        $this->assertSanitizedWidget($code);

        $admin = new User();
        $admin->rating = Rating::SUPER;
        $this->actingAs($admin);

        $this->assertSanitizedWidget($code);
    }

    private function assertSanitizedWidget(string $code): void
    {
        $html = app(WidgetParser::class)->parseXml($code);

        $this->assertStringContainsString('<strong>QA987</strong>', $html);
        $this->assertStringContainsString('<em>café</em>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onclick', $html);
    }
}
