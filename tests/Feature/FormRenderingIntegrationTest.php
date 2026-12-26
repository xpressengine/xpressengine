<?php

/**
 * Class FormRenderingIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Facades\XeFrontend;
use App\UIObjects\Form\FormDate;
use App\UIObjects\Form\FormDatetime;
use App\UIObjects\Form\FormTime;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\HtmlString;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Events\EditorCompileEvent;

/**
 * Class FormRenderingIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormRenderingIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_readonly_ratings_submit_separate_values(): void
    {
        $rating = uio(
            'formFeedback',
            [
                'name' => 'scores.first',
                'id' => 'first-rating',
                'star' => 3.5,
                'max-rating' => 10,
                'increment' => 0.5,
                'label' => 'First rating',
            ],
        );

        $this->assertInstanceOf(HtmlString::class, $rating);

        $html = $rating->toHtml();

        $this->assertSame($html, $rating->toHtml());

        $readonlyRating = uio(
            'formFeedback',
            [
                'name' => 'scores.second',
                'id' => 'second-rating',
                'value' => 0,
                'read-only' => true,
                'label' => 'Second rating',
            ],
        );

        $this->assertInstanceOf(HtmlString::class, $readonlyRating);

        $html .= $readonlyRating->toHtml();

        $document = new DOMDocument();
        $document->loadHTML(
            '<html><body><form>'.$html.'</form></body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        $xpath = new DOMXPath($document);
        $first = $xpath->query('//div[@id="first-rating"]//input[@name="scores[first]"]')
            ->item(0);

        $second = $xpath->query('//div[@id="second-rating"]//input[@name="scores[second]"]')
            ->item(0);

        $this->assertInstanceOf(DOMElement::class, $first);
        $this->assertInstanceOf(DOMElement::class, $second);
        $this->assertSame('scores[first]', $first->getAttribute('name'));
        $this->assertSame('3.5', $first->getAttribute('value'));
        $this->assertSame('scores[second]', $second->getAttribute('name'));
        $this->assertSame('0', $second->getAttribute('value'));
        $this->assertFalse($second->hasAttribute('disabled'));
    }

    public function test_date_and_time_share_constructor_contract(): void
    {
        foreach ([
            [
                FormDate::class,
                'date',
                '2026-12-18',
            ],
            [
                FormDatetime::class,
                'text',
                '2026-12-18T09:30',
            ],
            [
                FormTime::class,
                'time',
                '09:30',
            ],
        ] as [$class, $type, $value]) {
            $component = new $class([
                'name' => 'settings.start',
                'value' => $value,
                'type' => 'text',
            ]);

            $document = new DOMDocument();
            $document->loadHTML((string) $component);
            $input = $document->getElementsByTagName('input')->item(0);

            $this->assertInstanceOf(DOMElement::class, $input);
            $this->assertSame($type, $input->getAttribute('type'));
            $this->assertSame('settings[start]', $input->getAttribute('name'));
            $this->assertSame($value, $input->getAttribute('value'));
        }
    }

    public function test_editor_blocks_css_and_closing_tag_injection(): void
    {
        $config = new ConfigEntity();
        $config->set('fontSize', '12px;} </style><script>badEditorStyle()</script>');
        $config->set('fontFamily', ['Noto Sans', 'bad; color: red']);

        /** @var AbstractEditor&MockInterface $editor */
        $editor = Mockery::mock(AbstractEditor::class);
        $editor->shouldReceive('getConfig')->andReturn($config);
        $editor->shouldReceive('getInstanceId')
            ->andReturn('style-test</style><script>');

        EditorCompileEvent::dispatch($editor);

        $html = (string) XeFrontend::output('html', 'head.append');

        $this->assertStringContainsString('font-family: "Noto Sans";', $html);
        $this->assertStringContainsString('\\3c ', $html);
        $this->assertStringNotContainsString('badEditorStyle', $html);
        $this->assertStringNotContainsString('bad; color', $html);
        $this->assertStringNotContainsString('</style><script>', $html);
    }
}
