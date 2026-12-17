<?php

namespace Xpressengine\Tests\Frontend;

use Mockery as m;
use ReflectionClass;
use Xpressengine\Editor\Textarea;

class AbstractEditorTest extends \PHPUnit\Framework\TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testLoadTools()
    {
        list($editors, $urls, $gate, $skins, $events, $frontend, $instanceId) = $this->getMocks();

        $instance = $this->getMockBuilder(Dummy::class)
            ->onlyMethods(['getTools'])
            ->setConstructorArgs([
                $editors,
                $urls,
                $gate,
                $skins,
                $events,
                $frontend,
                $instanceId,
            ])
            ->getMock();

        $mockTool1 = m::mock('Xpressengine\Editor\AbstractTool');
        $mockTool1->shouldReceive('initAssets');
        $mockTool2 = m::mock('Xpressengine\Editor\AbstractTool');
        $mockTool2->shouldReceive('initAssets');
        $instance->expects($this->once())->method('getTools')->willReturn([
            $mockTool1,
            $mockTool2,
        ]);

        $this->invokedMethod($instance, 'loadTools');
    }

    public function testGetTools()
    {
        list($editors, $urls, $gate, $skins, $events, $frontend, $instanceId) = $this->getMocks();

        $instance = $this->getMockBuilder(Dummy::class)
            ->onlyMethods(['getActivateToolIds'])
            ->setConstructorArgs([
                $editors,
                $urls,
                $gate,
                $skins,
                $events,
                $frontend,
                $instanceId,
            ])
            ->getMock();

        $instance->expects($this->once())->method('getActivateToolIds')->willReturn([
            'editortool/foo@bar',
            'editortool/baz@qux',
        ]);

        $mockTool = m::mock('Xpressengine\Editor\AbstractTool');
        $editors->shouldReceive('getTool')->once()->with('editortool/foo@bar', $instanceId)->andReturn($mockTool);
        $editors->shouldReceive('getTool')->once()->with('editortool/baz@qux', $instanceId)->andReturnNull();

        $tools = $instance->getTools();

        $this->assertEquals([$mockTool], $tools);
    }

    public function testRender()
    {
        list($editors, $urls, $gate, $skins, $events, $frontend, $instanceId) = $this->getMocks();

        $instance = $this->getMockBuilder(Dummy::class)
            ->onlyMethods([
                'loadTools',
                'getOptions',
                'getContentHtml',
                'getEditorScript',
            ])
            ->setConstructorArgs([
                $editors,
                $urls,
                $gate,
                $skins,
                $events,
                $frontend,
                $instanceId,
            ])
            ->getMock();

        $instance->expects($this->once())->method('loadTools');
        $instance->expects($this->once())->method('getOptions')
            ->willReturn([
                'content' => 'content body',
                'var' => 'foo',
            ]);
        $instance->expects($this->once())->method('getContentHtml')->willReturn('<div>content body</div>');
        $instance->expects($this->once())->method('getEditorScript')
            ->with([
                'content' => 'content body',
                'var' => 'foo',
            ])->willReturn('<script></script>');

        $events->shouldReceive('dispatch')->once()->with('xe.editor.render', $instance);
        $frontend->shouldReceive('js')->once()->andReturnSelf();
        $frontend->shouldReceive('load')->once();

        $content = $instance->render();

        $this->assertEquals('<div>content body</div><script></script>', $content);
    }

    public function testCompileKeepsStoredHashtagTextOutOfMarkupAndAttributes()
    {
        $content = '<span class="__xe_hashtag">#a" data-extra="b &lt;em&gt;tag&lt;/em&gt;</span>';

        $this->assertStringContainsString(
            '<a href="#a%22%20data-extra%3D%22b%20%3Cem%3Etag%3C%2Fem%3E" class="__xe_hashtag">'
            .'#a&quot; data-extra=&quot;b &lt;em&gt;tag&lt;/em&gt;</a>',
            $this->compileContent($content, true)
        );
    }

    public function testCompilePreservesMarkupAndEntityDepthAroundHashtags()
    {
        $content = '<p><strong>A &amp; B</strong> <span class="__xe_hashtag">#XE</span> '
            .'<span class="__xe_hashtag">#한글&amp;C++ &amp;lt;</span></p>';

        $this->assertStringContainsString(
            '<p><strong>A &amp; B</strong> <a href="#XE" class="__xe_hashtag">#XE</a> '
            .'<a href="#%ED%95%9C%EA%B8%80%26C%2B%2B%20%26lt%3B" class="__xe_hashtag">#한글&amp;C++ &amp;lt;</a></p>',
            $this->compileContent($content, true)
        );
    }

    public function testCompileLeavesPlainTextHashtagMarkupEscaped()
    {
        $content = '<span class="__xe_hashtag">#XE</span>';

        $this->assertStringContainsString(
            '&lt;span class=&quot;__xe_hashtag&quot;&gt;#XE&lt;/span&gt;',
            $this->compileContent($content, false)
        );
    }

    private function compileContent($content, $htmlable)
    {
        $args = $this->getMocks();
        $editor = new Dummy(...$args);
        $args[4]->shouldReceive('dispatch')->once()->with('xe.editor.compile', $editor);

        return $editor->compile($content, $htmlable);
    }

    private function invokedMethod($object, $methodName, $arguments = [])
    {
        $rfc = new ReflectionClass($object);
        $method = $rfc->getMethod($methodName);

        return $method->invokeArgs($object, $arguments);
    }

    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Editor\EditorHandler'),
            m::mock('Illuminate\Contracts\Routing\UrlGenerator'),
            m::mock('Illuminate\Contracts\Auth\Access\Gate'),
            m::mock('Xpressengine\Skin\SkinHandler'),
            m::mock('Illuminate\Contracts\Events\Dispatcher'),
            m::mock('Xpressengine\Presenter\Html\FrontendHandler'),
            'someinstanceid',
        ];
    }
}

class Dummy extends Textarea
{
    public static function resolveImage($ids = [])
    {
        return [];
    }

    protected function resolveConfig($instanceId)
    {
        return m::mock('Xpressengine\Config\ConfigEntity');
    }
}
