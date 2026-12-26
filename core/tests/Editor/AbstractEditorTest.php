<?php

/**
 * Class AbstractEditorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator as IlluminateTranslator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Constructs\AbstractTool;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Editor\Rules\EditorFileUploadRule;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Translation\Translator;

/**
 * Class AbstractEditorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AbstractEditorTest extends TestCase
{
    public function test_load_tools(): void
    {
        [
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        ] = $this->getMocks();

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

        $mockTool1 = $this->getMockBuilder(AbstractTool::class)
            ->setConstructorArgs([$instanceId])
            ->onlyMethods(['initAssets', 'compile', 'getIcon'])
            ->getMock();

        $mockTool1->expects($this->once())->method('initAssets');

        $mockTool2 = $this->getMockBuilder(AbstractTool::class)
            ->setConstructorArgs([$instanceId])
            ->onlyMethods(['initAssets', 'compile', 'getIcon'])
            ->getMock();

        $mockTool2->expects($this->once())->method('initAssets');

        $instance->expects($this->once())
            ->method('getTools')
            ->willReturn([$mockTool1, $mockTool2]);

        $this->invokedMethod($instance, 'loadTools');
    }

    public function test_get_tools(): void
    {
        $editors = $this->createMock(EditorHandler::class);
        [
            ,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        ] = $this->getMocks(editors: $editors);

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

        $instance->expects($this->once())
            ->method('getActivateToolIds')
            ->willReturn([
                'editortool/foo@bar',
                'editortool/baz@qux',
            ]);

        $mockTool = $this->createStub(AbstractTool::class);

        $editors->expects($this->exactly(2))
            ->method('getTool')
            ->willReturnMap([
                [
                    'editortool/foo@bar',
                    $instanceId,
                    $mockTool,
                ],
                [
                    'editortool/baz@qux',
                    $instanceId,
                    null,
                ],
            ]);

        $tools = $instance->getTools();

        $this->assertEquals([$mockTool], $tools);
    }

    public function test_render(): void
    {
        $events = $this->createMock(Dispatcher::class);
        [
            $editors,
            $urls,
            $gate,
            $skins,
            ,
            $frontend,
            $instanceId,
        ] = $this->getMocks(events: $events);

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

        $instance->expects($this->once())
            ->method('getOptions')
            ->willReturn([
                'content' => 'content body',
                'var' => 'foo',
            ]);

        $instance->expects($this->once())
            ->method('getContentHtml')
            ->willReturn('<div>content body</div>');

        $instance->expects($this->once())
            ->method('getEditorScript')
            ->with([
                'content' => 'content body',
                'var' => 'foo',
            ])
            ->willReturn('<script></script>');

        $events->expects($this->once())->method('dispatch');

        $content = $instance->render();

        $this->assertEquals('<div>content body</div><script></script>', $content);
    }

    public function test_missing_resolver_yields_empty_image_list(): void
    {
        $this->assertSame([], AbstractEditor::resolveImage(['image-1']));
    }

    public function test_legacy_abstract_editor_remains_extensible(): void
    {
        $legacyClass = \Xpressengine\Editor\AbstractEditor::class;

        $this->assertTrue(class_exists($legacyClass));
        $this->assertSame(AbstractEditor::class, get_parent_class($legacyClass));
    }

    public function test_legacy_abstract_tool_remains_extensible(): void
    {
        $legacyClass = \Xpressengine\Editor\AbstractTool::class;

        $this->assertTrue(class_exists($legacyClass));
        $this->assertSame(AbstractTool::class, get_parent_class($legacyClass));
    }

    public function test_no_privileges_without_determiner(): void
    {
        [
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        ] = $this->getMocks();

        $dummy = new Dummy(
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        );

        $this->assertFalse($dummy->isPrivileged());
    }

    public function test_normalizes_upload_size_and_extensions(): void
    {
        [
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        ] = $this->getMocks();

        $dummy = new Dummy(
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        );

        $configEntity = new ConfigEntity();
        $configEntity->set('fileMaxSize', '2');
        $configEntity->set('extensions', 'JPG, png');
        $dummy->setConfig($configEntity);

        $this->assertSame(2.0, $dummy->uploadedFileMaxSize());
        $this->assertFalse($dummy->isOverUploadedFileMaxSize(2 * 1_024 * 1_024 - 1));
        $this->assertTrue($dummy->isOverUploadedFileMaxSize(2 * 1_024 * 1_024));
        $this->assertSame(['jpg', 'png'], $dummy->extensions());
        $this->assertTrue($dummy->isAllowedFileExtension('JPG'));
        $this->assertFalse($dummy->isAllowedFileExtension('gif'));

        $configEntity->set('fileMaxSize', 0);

        $this->assertSame(0.0, $dummy->uploadedFileMaxSize());
        $this->assertFalse($dummy->isOverUploadedFileMaxSize(1));
    }

    public function test_privileged_options_inherit_size_limit(): void
    {
        [
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        ] = $this->getMocks();

        $dummy = new Dummy(
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        );

        $globalConfig = new ConfigEntity(['name' => 'editor']);
        $globalConfig->set('fileMaxSize', '2');

        $instanceConfig = new ConfigEntity(['name' => 'editor.instance']);
        $instanceConfig->set('fileMaxSize', 0);
        $instanceConfig->setParent($globalConfig);
        $dummy->setConfig($instanceConfig);

        AbstractEditor::setPrivilegedDeterminer(static fn (): bool => true);

        $options = $this->invokedMethod(
            $dummy,
            'addPrivilegedLimits',
            [
                [
                    'fileMaxSize' => null,
                    'attachMaxSize' => null,
                ],
            ],
        );

        $this->assertSame(2.0, $dummy->uploadedFileMaxSize());
        $this->assertSame(2.0, $options['fileMaxSize']);
    }

    public function test_accepts_allowed_file_size_and_extension(): void
    {
        [
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        ] = $this->getMocks();

        $dummy = new Dummy(
            $editors,
            $urls,
            $gate,
            $skins,
            $events,
            $frontend,
            $instanceId,
        );

        $configEntity = new ConfigEntity();
        $configEntity->set('fileMaxSize', 1);
        $configEntity->set('extensions', '*');
        $dummy->setConfig($configEntity);

        $uploadedFile = $this->createStub(UploadedFile::class);
        $uploadedFile->method('getSize')->willReturn(512);
        $uploadedFile->method('getClientOriginalExtension')
            ->willReturn('php');

        $container = new Container();
        $container->instance(Translator::class, $this->createStub(Translator::class));
        Container::setInstance($container);

        $editorFileUploadRule = EditorFileUploadRule::make($dummy);

        $validator = (new Factory(
            new IlluminateTranslator(new ArrayLoader(), 'en'),
        ))->make(
            ['file' => $uploadedFile],
            [
                'file' => [
                    $editorFileUploadRule,
                ],
            ],
        );

        $this->assertTrue($validator->passes());

        $extensionlessUploadedFile = $this->createStub(UploadedFile::class);
        $extensionlessUploadedFile->method('getSize')->willReturn(512);
        $extensionlessUploadedFile->method('getClientOriginalExtension')
            ->willReturn('');

        $extensionlessUploadedFile->method('guessExtension')
            ->willReturn(null);

        $extensionlessValidator = (new Factory(
            new IlluminateTranslator(new ArrayLoader(), 'en'),
        ))->make(
            ['file' => $extensionlessUploadedFile],
            [
                'file' => [
                    $editorFileUploadRule,
                ],
            ],
        );

        $this->assertTrue($extensionlessValidator->passes());
    }

    public function test_compile_escapes_hashtag_text_and_attributes(): void
    {
        $content = '<span class="__xe_hashtag">#a" data-extra="b &lt;em&gt;tag&lt;/em&gt;</span>';

        $this->assertStringContainsString(
            '<a class="__xe_hashtag" href="#a%22%20data-extra%3D%22b%20%3Cem%3Etag%3C%2Fem%3E">'
            .'#a&quot; data-extra=&quot;b &lt;em&gt;tag&lt;/em&gt;</a>',
            $this->compileContent($content, true),
        );
    }

    public function test_preserves_hashtag_markup_and_entity_depth(): void
    {
        $content = '<p><strong>A &amp; B</strong> <span class="__xe_hashtag">#XE</span> '
            .'<span class="__xe_hashtag">#한글&amp;C++ &amp;lt;</span></p>';

        $this->assertStringContainsString(
            '<p><strong>A &amp; B</strong> <a class="__xe_hashtag" href="#XE">#XE</a> '
            .'<a class="__xe_hashtag" href="#%ED%95%9C%EA%B8%80%26C%2B%2B%20%26lt%3B">#한글&amp;C++ &amp;lt;</a></p>',
            $this->compileContent($content, true),
        );
    }

    public function test_keeps_plain_text_hashtags_escaped(): void
    {
        $content = '<span class="__xe_hashtag">#XE</span>';

        $this->assertStringContainsString(
            '&lt;span class=&quot;__xe_hashtag&quot;&gt;#XE&lt;/span&gt;',
            $this->compileContent($content, false),
        );
    }

    public function test_initialization_escapes_script_payload(): void
    {
        $editor = new Dummy(...$this->getMocks());
        $editor->setConfig(new ConfigEntity([
            'name' => 'editor.board',
            'vars' => '{"tools":[]}',
        ]));

        $editor->setArguments(['contentDomId' => '\'</script><script>alert(1)</script>']);

        $script = $this->invokedMethod(
            $editor,
            'getEditorScript',
            [
                [
                    'content' => '</script><img src=x>',
                ],
            ],
        );

        $this->assertSame(1, substr_count($script, '</script>'));
        $this->assertStringNotContainsString('<img', $script);
        $this->assertStringContainsString('\\u003C', $script);
    }

    public function test_upload_limits_and_extension_cleanup(): void
    {
        $parent = new ConfigEntity([
            'name' => 'editor',
            'vars' => '{"fileMaxSize":4,"attachMaxSize":20}',
        ]);

        $child = new ConfigEntity([
            'name' => 'editor.board',
            'vars' => '{"fileMaxSize":0,"attachMaxSize":"invalid","extensions":" JPG, png, "}',
        ]);

        $child->setParent($parent);

        $editor = new Dummy(...$this->getMocks());
        $editor->setConfig($child);

        $this->assertSame(4.0, $editor->uploadedFileMaxSize());
        $this->assertFalse($editor->isOverUploadedFileMaxSize(4 * 1_024 * 1_024 - 1));
        $this->assertTrue($editor->isOverUploadedFileMaxSize(4 * 1_024 * 1_024));
        $this->assertTrue($editor->isAllowedFileExtension('JPG'));
        $this->assertFalse($editor->isAllowedFileExtension('php'));

        $this->assertSame(
            [
                'jpg',
                'png',
            ],
            $editor->extensions(),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetEditorRuntimeCallbacks();
    }

    protected function tearDown(): void
    {
        $this->resetEditorRuntimeCallbacks();

        Container::setInstance();
    }

    /**
     * @param array<int, mixed> $arguments
     */
    private function invokedMethod(
        MockObject|Dummy $object,
        string $methodName,
        array $arguments = [],
    ): mixed {
        $reflectionClass = new ReflectionClass($object);
        $reflectionMethod = $reflectionClass->getMethod($methodName);

        return $reflectionMethod->invokeArgs($object, $arguments);
    }

    private function resetEditorRuntimeCallbacks(): void
    {
        $this->setStaticProperty(AbstractEditor::class, 'imageResolver', null);
        $this->setStaticProperty(AbstractEditor::class, 'privilegedDeterminer', null);
    }

    private function setStaticProperty(
        string $className,
        string $propertyName,
        mixed $value,
    ): void {
        $reflectionProperty = new ReflectionProperty($className, $propertyName);
        $reflectionProperty->setValue(null, $value);
    }

    private function compileContent(string $content, bool $htmlable): string
    {
        return (new Dummy(...$this->getMocks()))->compile($content, $htmlable);
    }

    /**
     * @return array{
     *     EditorHandler,
     *     UrlGenerator,
     *     Gate,
     *     SkinHandler,
     *     Dispatcher,
     *     FrontendHandler,
     *     string
     * }
     */
    private function getMocks(?EditorHandler $editors = null, ?Dispatcher $events = null): array
    {
        return [
            $editors ?? $this->createStub(EditorHandler::class),
            $this->createStub(UrlGenerator::class),
            $this->createStub(Gate::class),
            $this->createStub(SkinHandler::class),
            $events ?? $this->createStub(Dispatcher::class),
            $this->createStub(FrontendHandler::class),
            'someinstanceid',
        ];
    }
}

/**
 * Class Dummy
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Dummy extends AbstractEditor
{
    public function getName(): string
    {
        return 'dummy';
    }

    public function htmlable(): bool
    {
        return false;
    }

    protected function compileBody(string $content): string
    {
        return $content;
    }
}
