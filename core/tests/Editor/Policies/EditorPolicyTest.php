<?php

/**
 * Class EditorPolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Editor\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Editor\Policies;

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Factories\EditorGrantFactory;
use Xpressengine\Editor\Policies\EditorPolicy;
use Xpressengine\Editor\Stores\EditorConfigStore;
use Xpressengine\Editor\Stores\EditorPermissionStore;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\User\UserInterface;

/**
 * Class EditorPolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Editor\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorPolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private MockInterface $mock;

    public function test_disabled_upload_skips_permission_check(): void
    {
        $mock = $this->makeRepository();
        $mock->shouldNotReceive('findByName');
        $mock->shouldNotReceive('fetchAncestor');

        $editorPermissionStore = $this->makeEditorPermissionStore($mock);

        /** @var GateContract&MockInterface $gate */
        $gate = Mockery::mock(GateContract::class);
        $gate->shouldNotReceive('forUser');

        $editorPolicy = new EditorPolicy($editorPermissionStore, $gate);

        self::assertFalse(
            $editorPolicy->upload(
                $this->makeUser(),
                $this->makeEditor(uploadActive: false),
            ),
        );
    }

    public function test_upload_allowed_with_permission(): void
    {
        $user = $this->makeUser();
        $editor = $this->makeEditor(
            uploadActive: true,
            instanceId: 'editor.main',
        );

        $permission = new Permission([
            'site_key' => 'default',
            'name' => 'editor.editor.main',
        ]);

        $mock = $this->makeRepository();
        $mock
            ->shouldReceive('findByName')
            ->once()
            ->with('default', 'editor.editor.main')
            ->andReturn($permission);
        $mock
            ->shouldReceive('fetchAncestor')
            ->once()
            ->with('default', 'editor.editor.main')
            ->andReturn([]);

        $editorPermissionStore = $this->makeEditorPermissionStore($mock);

        /** @var GateContract&MockInterface $gate */
        $gate = Mockery::mock(GateContract::class);
        $gate
            ->shouldReceive('forUser')
            ->once()
            ->with($user)
            ->andReturnSelf();
        $gate
            ->shouldReceive('allows')
            ->once()
            ->with(EditorPolicy::UPLOAD, $permission)
            ->andReturn(true);

        $editorPolicy = new EditorPolicy($editorPermissionStore, $gate);

        self::assertTrue($editorPolicy->upload($user, $editor));
    }

    public function test_download_allowed_without_permission_rule(): void
    {
        $user = $this->makeUser();
        $editor = $this->makeEditor(instanceId: 'editor.main');

        $mock = $this->makeRepository();
        $mock
            ->shouldReceive('findByName')
            ->once()
            ->with('default', 'editor.editor.main')
            ->andReturnNull();

        $mock->shouldNotReceive('fetchAncestor');

        $editorPermissionStore = $this->makeEditorPermissionStore($mock);

        /** @var GateContract&MockInterface $gate */
        $gate = Mockery::mock(GateContract::class);
        $gate->shouldNotReceive('forUser');

        $editorPolicy = new EditorPolicy($editorPermissionStore, $gate);

        self::assertTrue($editorPolicy->download($user, $editor));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container();
        $this->mock = Mockery::mock();
        $this->mock->shouldReceive('getCurrentSiteKey')
            ->andReturn('default');
        $container->instance(\Xpressengine\Site\SiteHandler::class, $this->mock);

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance();

        parent::tearDown();
    }

    private function makeEditor(
        bool $uploadActive = true,
        string $instanceId = 'editor.default',
    ): AbstractEditor {
        /** @var EditorPolicyTestEditor&Stub $editor */
        $editor = $this->createStub(EditorPolicyTestEditor::class);

        $configEntity = new ConfigEntity();
        $configEntity->set('uploadActive', $uploadActive);

        $editor->method('getConfig')->willReturn($configEntity);
        $editor->method('getInstanceId')->willReturn($instanceId);

        return $editor;
    }

    private function makeUser(): UserInterface
    {
        return Mockery::mock(UserInterface::class);
    }

    /**
     * @param (PermissionRepository&MockInterface)|null $mock
     */
    private function makeEditorPermissionStore(?MockInterface $mock = null): EditorPermissionStore
    {
        return new EditorPermissionStore(
            new PermissionHandler($mock ?: $this->makeRepository()),
            new EditorGrantFactory(),
            new EditorConfigStore($this->createStub(\Xpressengine\Config\ConfigManager::class)),
        );
    }

    /**
     * @return PermissionRepository&MockInterface
     */
    private function makeRepository(): MockInterface
    {
        /** @var PermissionRepository&MockInterface $repository */
        $repository = Mockery::mock(PermissionRepository::class);

        return $repository;
    }
}

/**
 * Class EditorPolicyTestEditor
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Editor\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EditorPolicyTestEditor extends AbstractEditor
{
    public function getName(): string
    {
        return 'policy-test-editor';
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
