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

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\TestWith;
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
    #[TestWith([1])]
    #[TestWith([800])]
    public function test_skin_reselection_preserves_html_entities_in_post_body(int $repeat): void
    {
        $this->actingAsWidgetEditor();

        $widget = HtmlWidget::getId();
        $skin = HtmlWidgetSkin::getId();
        $content = str_repeat('<strong>한글 &amp; &lt; &quot; &#39; + # % " café</strong>', $repeat);
        $code = json_enc([
            '@attributes' => [
                'id' => $widget,
                'skin-id' => $skin,
            ],
            'content' => $content,
        ]);

        $setup = $this->widgetFragment(route('settings.widget.setup'), [
            'code' => $code,
        ]);
        $skinUrl = $setup->evaluate('string(//div[@class="widget-skins"]/@data-url)');
        $storedCode = json_dec($setup->evaluate('string(//div[@class="widget-skins"]/@data-code)'));
        $this->assertSame($code, $storedCode);

        $skins = $this->widgetFragment($skinUrl, [
            'widget' => $widget,
        ]);
        $formUrl = $skins->evaluate('string(//option[@value="'.$skin.'"]/@data-url)');
        $this->assertSame(route('settings.widget.form', compact('widget', 'skin')), $formUrl);

        $form = $this->widgetFragment($formUrl, [
            'code' => $storedCode,
        ]);
        $this->assertSame($content, $form->evaluate('string(//textarea[@name="content"])'));
    }

    public function test_skin_only_response_does_not_replace_widget_inputs(): void
    {
        $this->actingAsWidgetEditor();

        $skin = HtmlWidgetSkin::getId();
        $url = route('settings.widget.form', [
            'widget' => HtmlWidget::getId(),
            'skin' => $skin,
        ]);
        $settings = $this->widgetFragment($url, [
            'skin_only' => 1,
        ]);

        $this->assertSame($skin, $settings->evaluate('string(//input[@name="@skin-id"]/@value)'));
        $this->assertFalse($settings->evaluate('boolean(//form | //*[@name="content" or @name="@title"])'));
    }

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

        $admin = new User;
        $admin->rating = Rating::SUPER;
        $this->actingAs($admin);

        $this->assertSanitizedWidget($code);
    }

    private function actingAsWidgetEditor(): void
    {
        $admin = new User;
        $admin->id = 'widget-editor';
        $admin->status = User::STATUS_ACTIVATED;
        $admin->rating = Rating::SUPER;
        $this->actingAs($admin);
    }

    private function widgetFragment(string $url, array $data): DOMXPath
    {
        $html = $this->withSession([])
            ->post($url, $data, [
                'X-CSRF-TOKEN' => csrf_token(),
            ])
            ->assertOk()
            ->json('result');
        $document = new DOMDocument;
        $document->loadHTML('<meta charset="utf-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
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
