<?php

namespace Xpressengine\Tests\Widget;

use PHPUnit\Framework\TestCase;
use Xpressengine\UIObject\Element;
use Xpressengine\Widget\Presenters\AbstractPresenter;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetHandler;
use Xpressengine\Widget\WidgetParser;
use Mockery;

class WidgetLayoutSecurityTest extends TestCase
{
    public function testLayoutSettingsCannotInjectEventsOrExecutableStyles(): void
    {
        $presenter = new class([]) extends XEUIPresenter {
            public function attributes(array $options): string
            {
                $element = new Element('div');
                $this->setElementAttributes($element, $options);
                return $element->render();
            }
        };
        $html = $presenter->attributes([
            'onclick' => 'alert(1)',
            'title' => '\" onmouseover=\"alert(2)',
            'style' => ['color' => 'red', 'background' => 'url(javascript:alert(3))'],
            'data-label' => '한글 & text',
        ]);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('url(', $html);
        $this->assertStringContainsString('style="color: red; "', $html);
        $this->assertStringContainsString('data-label="한글 &amp; text"', $html);
        $this->assertStringNotContainsString('" onmouseover="', $html);
    }

    public function testHtmlElementsEscapeAttributesAndRespectBooleanAttributes(): void
    {
        $element = new Element('input', ['disabled' => true, 'readonly' => false, 'value' => '"<한글>&']);
        $this->assertSame('<input disabled value="&quot;&lt;한글&gt;&amp;">', $element->render());
        $element->attr('disabled', false)->attr('readonly', true)->attr('required', null);
        $this->assertStringContainsString(' readonly', $element->render());
        $this->assertStringNotContainsString('disabled', $element->render());
        $this->assertStringNotContainsString('required', $element->render());
    }

    public function testMalformedLayoutSiblingsDoNotDiscardValidColumns(): void
    {
        $presenter = new XEUIPresenter([
            null,
            'invalid row',
            ['cols' => [null, 'invalid column', ['grid' => ['md' => 12], 'options' => null, 'widgets' => [null]]]],
        ]);
        $this->assertStringContainsString('xe-col-md-12', $presenter->render());
    }

    public function testPresenterLifecycleAllowsElementCustomizationBeforeSerialization(): void
    {
        $previous = \Illuminate\Container\Container::getInstance();
        $container = new \Illuminate\Container\Container;
        $events = new \Illuminate\Events\Dispatcher($container);
        $container->instance('events', $events);
        \Illuminate\Container\Container::setInstance($container);
        $seen = [];
        $events->listen('*', function ($name, $payload) use (&$seen) {
            $event = $payload[0];
            $seen[] = $event::class;
            if ($event instanceof \Xpressengine\Widget\Events\Presenter\ColumnContentElementCreated) {
                $event->element->attr('data-hook', 'column');
            }
        });
        try {
            $presenter = new \Xpressengine\Widget\Presenters\ContainerPresenter([
                ['rows' => [['cols' => [['grid' => ['md' => 12], 'widgets' => []]]]]],
            ]);
            $this->assertStringContainsString('data-hook="column"', $presenter->render());
            $this->assertSame([
                \Xpressengine\Widget\Events\Presenter\PresenterRenderStarting::class,
                \Xpressengine\Widget\Events\Presenter\ColumnContentElementCreated::class,
                \Xpressengine\Widget\Events\Presenter\RowContentElementCreated::class,
                \Xpressengine\Widget\Events\Presenter\ContainerContentElementCreated::class,
                \Xpressengine\Widget\Events\Presenter\PresenterRendered::class,
                \Xpressengine\Widget\Events\Presenter\PresenterRenderFinished::class,
            ], $seen);
        } finally {
            \Illuminate\Container\Container::setInstance($previous);
        }
    }

    public function testLayoutPreservesHtmlWidgetSettingsUntilSingleXmlEscaping(): void
    {
        $generator = new \ReflectionProperty(AbstractPresenter::class, 'generator');
        $previous = $generator->getValue();
        $handler = (new \ReflectionClass(WidgetHandler::class))->newInstanceWithoutConstructor();
        $parser = new WidgetParser(Mockery::mock(WidgetHandler::class));
        $presenter = new class([]) extends XEUIPresenter {
            public function widget(array $payload): string
            {
                return $this->getWidget($payload);
            }
        };
        try {
            AbstractPresenter::setWidgetCodeGenerator(fn($id, $inputs) => $handler->generateXml('xe-widget', $inputs));
            $payload = ['@attributes' => ['id' => 'html', 'title' => 'Café 한글'], 'content' => '<strong>한글 & Café</strong>'];
            $this->assertSame($payload, $parser->parseCode($presenter->widget($payload)));
        } finally {
            $generator->setValue(null, $previous);
            Mockery::close();
        }
    }
}
