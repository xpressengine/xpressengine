<?php

/**
 * Class EditorHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use Exception;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Facade;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Editor\Actions\CompileContentAction;
use Xpressengine\Editor\Actions\RenderEditorAction;
use Xpressengine\Editor\Actions\ResolveAttachedFilesAction;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Constructs\AbstractTool;
use Xpressengine\Editor\EditorFactory;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Editor\Exceptions\EditorNotFoundException;
use Xpressengine\Editor\Stores\DefaultEditorStore;
use Xpressengine\Editor\Stores\EditorComponentStore;
use Xpressengine\Editor\Stores\EditorConfigStore;
use Xpressengine\Editor\Stores\EditorPermissionStore;
use Xpressengine\Http\Request;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;

/**
 * Class EditorHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_all(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        $register->shouldReceive('get')
            ->once()
            ->with('editor')
            ->andReturn([
                'editor/foo@bar' => 'class1',
                'editor/baz@qux' => 'class2',
            ]);

        $all = $editorHandler->getAll();

        $this->assertEquals(
            [
                'editor/foo@bar' => 'class1',
                'editor/baz@qux' => 'class2',
            ],
            $all,
        );
    }

    public function test_set_instance_rejects_missing_editor(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        $register->shouldReceive('get')
            ->once()
            ->with('editor/foo@bar')
            ->andReturnNull();

        try {
            $editorHandler->setInstance('someinstanceid', 'editor/foo@bar');

            $this->fail('Expected EditorNotFoundException was not thrown.');
        } catch (Exception $e) {
            $this->assertInstanceOf(EditorNotFoundException::class, $e);
        }
    }

    public function test_set_instance(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
            , $configManager,
            $permissionRepository,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        $register->shouldReceive('get')
            ->once()
            ->with('editor/foo@bar')
            ->andReturn('stdClass');

        $permissionRepository->shouldReceive('findByName')
            ->once()
            ->with('default', 'editor.someinstanceid')
            ->andReturnNull();
        $permissionRepository->shouldReceive('fetchAncestor')
            ->once()
            ->with('default', 'editor.someinstanceid')
            ->andReturn([]);
        $permissionRepository->shouldReceive('findByName')
            ->once()
            ->with('default', 'editor')
            ->andReturn(new Permission([
                'site_key' => 'default',
                'name' => 'editor',
            ]));
        $permissionRepository->shouldReceive('insert')
            ->once()
            ->with(m::on(static fn (Permission $permission): bool => $permission->name === 'editor.someinstanceid'))
            ->andReturn(new Permission([
                'site_key' => 'default',
                'name' => 'editor.someinstanceid',
            ]));

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock(ConfigEntity::class);

        $configManager->shouldReceive('set')
            ->once()
            ->with(
                EditorConfigStore::SELECTED_EDITOR_CONFIG_KEY,
                ['someinstanceid' => 'editor/foo@bar'],
            )
            ->andReturn($mockConfig);

        $this->bindCurrentSite();

        $editorHandler->setInstance('someinstanceid', 'editor/foo@bar');

        $this->addToAssertionCount(1);
    }

    public function test_get_editor_id(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            , , $configManager,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock(ConfigEntity::class);
        $mockConfig->shouldReceive('get')
            ->with('someinstanceid')
            ->andReturn('editor/foo@bar');
        $mockConfig->shouldReceive('get')->with('unassigned')->andReturnNull();

        $configManager->shouldReceive('getOrNew')
            ->with(EditorConfigStore::SELECTED_EDITOR_CONFIG_KEY)
            ->andReturn($mockConfig);

        $this->assertSame('editor/foo@bar', $editorHandler->getEditorId('someinstanceid'));
        $this->assertNull($editorHandler->getEditorId('unassigned'));
    }

    public function test_get_editor(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
            $container,
            $configManager,
        ] = $this->getMocks();

        /** @var EditorHandler&MockObject $instance */
        $instance = $this->getMockBuilder(EditorHandler::class)
            ->onlyMethods(['getEditorId'])
            ->setConstructorArgs([
                $componentStore,
                $configs,
                $defaultEditorStore,
                $editorPermissionStore,
                $factory,
                $compileContent,
                $renderEditor,
                $resolveAttachedFiles,
            ])
            ->getMock();

        $instance->expects($this->once())
            ->method('getEditorId')
            ->with('someinstanceid')
            ->willReturn(null);

        $register->shouldReceive('get')
            ->once()
            ->with('editor/foo@bar')
            ->andReturn(EditorStub::class);

        /** @var ConfigEntity&MockInterface $mock */
        $mock = m::mock(ConfigEntity::class);
        $mock->shouldReceive('get')
            ->once()
            ->with('id')
            ->andReturn(null);
        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock(ConfigEntity::class);

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with(EditorConfigStore::CONFIG_KEY_PREFIX)
            ->andReturn($mock);
        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with('editor.someinstanceid')
            ->andReturn($mockConfig);

        /** @var AbstractEditor&MockInterface $mockEditor */
        $mockEditor = m::mock(AbstractEditor::class);
        $mockEditor->shouldReceive('setConfig')
            ->once()
            ->with($mockConfig);

        $container->shouldReceive('make')
            ->once()
            ->with(EditorStub::class, ['instanceId' => 'someinstanceid'])
            ->andReturn($mockEditor);

        $defaultEditorStore->setEditorId('editor/foo@bar');

        $editor = $instance->get('someinstanceid');

        $this->assertInstanceOf(AbstractEditor::class, $editor);
    }

    public function test_render(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
            $container,
            $configManager,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        /** @var AbstractEditor&MockInterface $mockEditor */
        $mockEditor = m::mock(AbstractEditor::class);
        /** @var ConfigEntity&MockInterface $mock */
        $mock = m::mock(ConfigEntity::class);
        /** @var ConfigEntity&MockInterface $globalConfig */
        $globalConfig = m::mock(ConfigEntity::class);
        /** @var ConfigEntity&MockInterface $instanceConfig */
        $instanceConfig = m::mock(ConfigEntity::class);

        $defaultEditorStore->setEditorId('editor/foo@bar');

        $register->shouldReceive('get')
            ->once()
            ->with('editor/foo@bar')
            ->andReturn(EditorStub::class);

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with(EditorConfigStore::SELECTED_EDITOR_CONFIG_KEY)
            ->andReturn($mock);
        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with(EditorConfigStore::CONFIG_KEY_PREFIX)
            ->andReturn($globalConfig);
        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with('editor.someinstanceid')
            ->andReturn($instanceConfig);

        $mock->shouldReceive('get')
            ->once()
            ->with('someinstanceid')
            ->andReturn(null);

        $globalConfig->shouldReceive('get')
            ->once()
            ->with('id')
            ->andReturn(null);

        $container->shouldReceive('make')
            ->once()
            ->with(EditorStub::class, ['instanceId' => 'someinstanceid'])
            ->andReturn($mockEditor);

        $mockEditor->shouldReceive('setConfig')
            ->once()
            ->with($instanceConfig);
        $mockEditor->shouldReceive('setArguments')
            ->once()
            ->with([
                'var1' => 'foo',
                'var2' => 'bar',
            ])
            ->andReturnSelf();
        $mockEditor->shouldReceive('render')
            ->once()
            ->andReturn('<div></div>');

        $html = $editorHandler->render(
            'someinstanceid',
            [
                'var1' => 'foo',
                'var2' => 'bar',
            ],
        );

        $this->assertEquals('<div></div>', $html);
    }

    public function test_get_tool_all(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        $register->shouldReceive('get')
            ->once()
            ->with('editortool')
            ->andReturn([
                'editortool/foo@bar' => 'class1',
                'editortool/baz@qux' => 'class2',
            ]);

        $all = $editorHandler->getToolAll();

        $this->assertEquals(
            [
                'editortool/foo@bar' => 'class1',
                'editortool/baz@qux' => 'class2',
            ],
            $all,
        );
    }

    public function test_set_tools(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            , , $configManager,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock(ConfigEntity::class);

        $configManager->shouldReceive('set')
            ->once()
            ->with(
                'editor.someinstanceid',
                [
                    'tools' => [
                        'editortool/foo@bar',
                    ],
                ],
            )
            ->andReturn($mockConfig);

        $editorHandler->setTools('someinstanceid', ['editortool/foo@bar']);

        $this->addToAssertionCount(1);
    }

    public function test_get_tool(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
            $container,
        ] = $this->getMocks();

        $editorHandler = new EditorHandler(
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
        );

        $register->shouldReceive('get')
            ->once()
            ->with('editortool/foo@bar')
            ->andReturn(EditorToolStub::class);
        $register->shouldReceive('get')
            ->once()
            ->with('editortool/some@tool')
            ->andReturnNull();

        $container->shouldReceive('make')
            ->once()
            ->with(EditorToolStub::class, ['instanceId' => 'someinstanceid'])
            ->andReturn(new EditorToolStub('someinstanceid'));

        $tool = $editorHandler->getTool('editortool/foo@bar', 'someinstanceid');

        $this->assertInstanceOf(EditorToolStub::class, $tool);

        $tool = $editorHandler->getTool('editortool/some@tool', 'someinstanceid');

        $this->assertNull($tool);
    }

    public function test_compile(): void
    {
        [
            $componentStore,
            $configs,
            $defaultEditorStore,
            $editorPermissionStore,
            $factory,
            $compileContent,
            $renderEditor,
            $resolveAttachedFiles,
            $register,
            $container,
            $configManager,
        ] = $this->getMocks();

        /** @var EditorHandler&MockObject $instance */
        $instance = $this->getMockBuilder(EditorHandler::class)
            ->onlyMethods(['getEditorId'])
            ->setConstructorArgs([
                $componentStore,
                $configs,
                $defaultEditorStore,
                $editorPermissionStore,
                $factory,
                $compileContent,
                $renderEditor,
                $resolveAttachedFiles,
            ])
            ->getMock();

        $instance->expects($this->once())
            ->method('getEditorId')
            ->with('someinstanceid')
            ->willReturn(null);

        $defaultEditorStore->setEditorId('editor/foo@bar');

        /** @var AbstractEditor&MockInterface $mockEditor */
        $mockEditor = m::mock(AbstractEditor::class);
        /** @var ConfigEntity&MockInterface $mock */
        $mock = m::mock(ConfigEntity::class);
        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock(ConfigEntity::class);

        $register->shouldReceive('get')
            ->once()
            ->with('editor/foo@bar')
            ->andReturn(EditorStub::class);

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with(EditorConfigStore::CONFIG_KEY_PREFIX)
            ->andReturn($mock);
        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with('editor.someinstanceid')
            ->andReturn($mockConfig);

        $mock->shouldReceive('get')
            ->once()
            ->with('id')
            ->andReturn(null);

        $container->shouldReceive('make')
            ->once()
            ->with(EditorStub::class, ['instanceId' => 'someinstanceid'])
            ->andReturn($mockEditor);

        $mockEditor->shouldReceive('setConfig')
            ->once()
            ->with($mockConfig);
        $mockEditor->shouldReceive('compile')
            ->with('<div></div>', true)
            ->andReturn('<div attr="foo"></div>');

        $content = $instance->compile('someinstanceid', '<div></div>', true);

        $this->assertEquals('<div attr="foo"></div>', $content);
    }

    public function test_compile_runs_only_known_tools(): void
    {
        [
            , , , , , $compileContent,
            , , $register,
            $container,
            $configManager,
        ] = $this->getMocks();

        /** @var AbstractEditor&MockInterface $mock */
        $mock = m::mock(AbstractEditor::class);
        $editorToolStub = new EditorToolStub('someinstanceid');

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock(ConfigEntity::class);

        $register->shouldReceive('get')
            ->once()
            ->with('editor/foo@bar')
            ->andReturn(EditorStub::class);
        $register->shouldReceive('get')
            ->once()
            ->with('editortool/foo@bar')
            ->andReturn(EditorToolStub::class);
        $register->shouldReceive('get')
            ->once()
            ->with('editortool/missing@tool')
            ->andReturnNull();

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->andReturn($mockConfig);

        $container->shouldReceive('make')
            ->once()
            ->with(EditorStub::class, ['instanceId' => 'someinstanceid'])
            ->andReturn($mock);
        $container->shouldReceive('make')
            ->once()
            ->with(EditorToolStub::class, ['instanceId' => 'someinstanceid'])
            ->andReturn($editorToolStub);

        $mock->shouldReceive('setConfig')
            ->once()
            ->with($mockConfig);
        $mock->shouldReceive('compile')
            ->once()
            ->andReturnUsing(static fn ($content) => $content);

        $content = '<img class="x" xe-tool-id="editortool/foo@bar">'
            .'<div xe-tool-id="editortool/missing@tool">payload</div>';

        $this->assertSame(
            '<img class="x" xe-tool-id="editortool/foo@bar">',
            $compileContent->compile('editor/foo@bar', 'someinstanceid', $content),
        );
    }

    public function test_sets_image_attachment_urls(): void
    {
        /** @var FileRepository&MockInterface $mock */
        $mock = m::mock(FileRepository::class);
        /** @var MediaManager&MockInterface $mediaManager */
        $mediaManager = m::mock(MediaManager::class);
        /** @var ImageRepository&MockInterface $imageRepository */
        $imageRepository = m::mock(ImageRepository::class);
        $resolveAttachedFilesAction = new ResolveAttachedFilesAction(
            $mock,
            $mediaManager,
            $imageRepository,
        );

        $file = new File;
        /** @var Media&MockInterface $media */
        $media = m::mock(Media::class);
        /** @var Media&MockInterface $thumbnail */
        $thumbnail = m::mock(Media::class);

        $file->setAttribute('attachment_editor', 'instance-id');
        $mock->shouldReceive('fetchAttachmentLinks')
            ->once()
            ->with('target-id')
            ->andReturn(new EloquentCollection([$file]));

        $mediaManager->shouldReceive('is')
            ->once()
            ->with($file)
            ->andReturnTrue();
        $mediaManager->shouldReceive('make')
            ->once()
            ->with($file)
            ->andReturn($media);

        $imageRepository->shouldReceive('getThumbnail')
            ->once()
            ->with($media, EditorHandler::THUMBNAIL_TYPE, 'M')
            ->andReturn($thumbnail);

        $thumbnail->shouldReceive('url')
            ->once()
            ->andReturn('https://example.test/thumbnail.jpg');

        $this->bindRequest();

        $attachedFiles = $resolveAttachedFilesAction->resolve('target-id');

        $this->assertSame([$file], $attachedFiles);
        $this->assertSame('https://example.test/thumbnail.jpg', $file->getAttribute('url'));
    }

    public function test_non_image_attachments_have_null_urls(): void
    {
        /** @var FileRepository&MockInterface $mock */
        $mock = m::mock(FileRepository::class);
        /** @var MediaManager&MockInterface $mediaManager */
        $mediaManager = m::mock(MediaManager::class);
        /** @var ImageRepository&MockInterface $imageRepository */
        $imageRepository = m::mock(ImageRepository::class);
        $resolveAttachedFilesAction = new ResolveAttachedFilesAction(
            $mock,
            $mediaManager,
            $imageRepository,
        );

        $file = new File;

        $file->setAttribute('attachment_editor', 'instance-id');
        $mock->shouldReceive('fetchAttachmentLinks')
            ->once()
            ->with('target-id')
            ->andReturn(new EloquentCollection([$file]));

        $mediaManager->shouldReceive('is')
            ->once()
            ->with($file)
            ->andReturnFalse();
        $mediaManager->shouldNotReceive('make');

        $imageRepository->shouldNotReceive('getThumbnail');

        $attachedFiles = $resolveAttachedFilesAction->resolve('target-id');

        $this->assertSame([$file], $attachedFiles);
        $this->assertNull($file->getAttribute('url'));
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance();
    }

    private function bindCurrentSite(): void
    {
        $application = new Container;
        $site = m::mock();
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $application->instance(\Xpressengine\Site\SiteHandler::class, $site);

        Container::setInstance($application);
        Facade::setFacadeApplication($application);
    }

    private function bindRequest(): void
    {
        $application = Container::getInstance();
        $request = new Request;
        $application->instance(Request::class, $request);

        Container::setInstance($application);
    }

    /**
     * @return array{
     *     0: EditorComponentStore,
     *     1: EditorConfigStore,
     *     2: DefaultEditorStore,
     *     3: EditorPermissionStore,
     *     4: EditorFactory,
     *     5: CompileContentAction,
     *     6: RenderEditorAction,
     *     7: ResolveAttachedFilesAction,
     *     8: PluginRegister&MockInterface,
     *     9: Container&MockInterface,
     *     10: ConfigManager&MockInterface,
     *     11: PermissionRepository&MockInterface
     * }
     */
    private function getMocks(): array
    {
        /** @var PluginRegister&MockInterface $mock */
        $mock = m::mock(PluginRegister::class);
        /** @var Container&MockInterface $container */
        $container = m::mock(Container::class);
        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock(ConfigManager::class);
        /** @var FileRepository&MockInterface $fileRepository */
        $fileRepository = m::mock(FileRepository::class);
        /** @var MediaManager&MockInterface $mediaManager */
        $mediaManager = m::mock(MediaManager::class);
        /** @var ImageRepository&MockInterface $imageRepository */
        $imageRepository = m::mock(ImageRepository::class);
        /** @var PermissionRepository&MockInterface $permissionRepository */
        $permissionRepository = m::mock(PermissionRepository::class);
        $permissionHandler = new PermissionHandler($permissionRepository);
        $editorComponentStore = new EditorComponentStore($mock);
        $editorConfigStore = new EditorConfigStore($configManager);
        $defaultEditorStore = new DefaultEditorStore;
        $editorPermissionStore = new EditorPermissionStore(
            $permissionHandler,
            new \Xpressengine\Editor\Factories\EditorGrantFactory,
            $editorConfigStore,
        );

        $editorFactory = new EditorFactory(
            $container,
            $editorComponentStore,
            $editorConfigStore,
        );

        return [
            $editorComponentStore,
            $editorConfigStore,
            $defaultEditorStore,
            $editorPermissionStore,
            $editorFactory,
            new CompileContentAction($editorFactory),
            new RenderEditorAction(
                $editorFactory,
                new ResolveAttachedFilesAction($fileRepository, $mediaManager, $imageRepository),
            ),
            new ResolveAttachedFilesAction($fileRepository, $mediaManager, $imageRepository),
            $mock,
            $container,
            $configManager,
            $permissionRepository,
        ];
    }
}

/**
 * Class EditorToolStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EditorToolStub extends AbstractTool
{
    public function initAssets()
    {
    }

    public function getIcon(): array
    {
        return [];
    }

    public function compile($content)
    {
        return $content;
    }
}

/**
 * Class EditorStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EditorStub extends AbstractEditor
{
    public function getName(): string
    {
        return 'stub';
    }

    public function htmlable(): bool
    {
        return true;
    }

    protected function compileBody(string $content): string
    {
        return $content;
    }
}
