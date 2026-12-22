<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Xpressengine\Foundation\Operator;
use Xpressengine\Permission\Grant;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

class PluginAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    private string $storage;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = $this->app->storagePath();
        $this->directory = sys_get_temp_dir().'/xe-plugin-authorization-'.bin2hex(random_bytes(8));
        foreach (['plugins', 'privates', 'app/plugin', 'logs'] as $path) {
            mkdir($this->directory.'/'.$path, 0700, true);
        }
        $this->app->useStoragePath($this->directory);
        $this->app->instance('path.plugins', $this->directory.'/plugins');
        $this->app->instance('path.privates', $this->directory.'/privates');
        $scanner = new PluginScanner(new MetaFileReader('composer.json'), plugins_path(), base_path());
        $handler = new PluginHandler(
            new PluginRepository(app('files'), $scanner, $this->directory.'/plugins.php'),
            app(PluginProvider::class),
            app('view'),
            app('xe.pluginRegister'),
            $this->app,
        );
        $handler->setConfig(app('xe.config'));
        $this->app->instance(PluginHandler::class, $handler);
        $this->app->instance(Operator::class, new Operator($this->directory.'/operations.json'));
        app('xe.permission')->register('settings', new Grant);
        app('xe.permission')->destroy('settings.plugin');
        file_put_contents(plugins_path('sentinel.txt'), 'installed plugin files must not change');
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->storage);
        (new Filesystem)->deleteDirectory($this->directory);
        parent::tearDown();
    }

    #[DataProvider('untrustedPermissions')]
    public function testUntrustedPluginMutationsLeaveFilesAndStateUntouched(string $state, bool $member): void
    {
        $permissions = app('xe.permission');
        $grant = match ($state) {
            'empty' => new Grant,
            'undefined' => (new Grant)->set('visible', Grant::RATING_TYPE, Rating::GUEST),
            'explicit-empty' => new Grant(['access' => []]),
            'except' => (new Grant)->set('access', ['rating' => Rating::GUEST, 'except' => ['member']]),
            default => null,
        };
        if ($grant !== null) {
            $permissions->register('settings.plugin', $grant);
        } elseif ($state === 'other-site') {
            $permissions->register('settings.plugin', (new Grant)->set('access', Grant::RATING_TYPE, Rating::USER), 'another-site');
        }
        if ($member) {
            $this->loginAs('member');
        }
        $configuration = app('xe.config')->get('plugin')->getPureAll();
        $before = $permissions->get('settings.plugin')?->getAttributes();

        foreach (['upload', 'activate', 'deactivate', 'destroy'] as $action) {
            $data = $action === 'upload'
                ? ['plugin' => UploadedFile::fake()->create('unauthorized.zip', 1, 'application/zip')]
                : ['pluginId' => ['authorization-fixture'], 'force' => true];
            $name = $action === 'destroy' ? 'settings.plugins.manage.destroy' : 'settings.plugins.manage.'.$action.'.store';
            $this->post(route($name, [], false), $data, ['Accept' => 'application/json'])->assertStatus(401);
            $this->assertSame($configuration, app('xe.config')->get('plugin')->getPureAll());
            $this->assertSame($before, $permissions->get('settings.plugin')?->getAttributes());
            $this->assertSame('installed plugin files must not change', file_get_contents(plugins_path('sentinel.txt')));
            $this->assertSame(['sentinel.txt'], array_values(array_diff(scandir(plugins_path()), ['.', '..'])));
            $this->assertSame([], array_values(array_diff(scandir($this->directory.'/privates'), ['.', '..'])));
            $this->assertSame([], array_values(array_diff(scandir($this->directory.'/app/plugin'), ['.', '..'])));
            $this->assertFileDoesNotExist($this->directory.'/operations.json');
            $this->assertFileDoesNotExist($this->directory.'/plugins.php');
        }
    }

    public static function untrustedPermissions(): iterable
    {
        foreach (['missing', 'empty', 'undefined', 'explicit-empty', 'except', 'other-site'] as $state) {
            yield $state.' / guest' => [$state, false];
            yield $state.' / member' => [$state, true];
        }
    }

    public function testOpeningPermissionSettingsDoesNotGiveMembersPluginManagementAccess(): void
    {
        $permissions = app('xe.permission');
        $this->assertNull($permissions->get('settings.plugin'));
        $this->loginAs('member');
        $url = route('settings.plugins.manage.activate.store', [], false);
        $this->postJson($url, ['pluginId' => ['authorization-fixture']])->assertStatus(401);

        $this->loginAs('admin');
        $this->get(route('settings.setting.permissions', [], false))->assertOk();
        $this->assertNotNull($permissions->get('settings.plugin'));
        $this->assertNull($permissions->get('settings.plugin')->pure('access'));

        $this->loginAs('member');
        $this->postJson($url, ['pluginId' => ['authorization-fixture']])->assertStatus(401);
        app('auth')->forgetGuards();
        $this->postJson($url, ['pluginId' => ['authorization-fixture']])->assertStatus(401);
        $this->assertFileDoesNotExist($this->directory.'/operations.json');
        $this->assertFileDoesNotExist($this->directory.'/plugins.php');
    }

    #[DataProvider('authorizedPermissions')]
    public function testAdministratorsAndExplicitDelegatesReachMutationValidation(string $state, string $actor): void
    {
        $permissions = app('xe.permission');
        if ($state === 'empty') {
            $permissions->register('settings.plugin', new Grant);
        } elseif ($state === 'allow') {
            $permissions->register('settings.plugin', (new Grant)->set('access', Grant::USER_TYPE, ['member']));
        } elseif ($state === 'inherit') {
            $permissions->register('settings', (new Grant)->set('access', Grant::USER_TYPE, ['member']));
            $permissions->register('settings.plugin', new Grant);
        }
        $this->loginAs($actor);
        $configuration = app('xe.config')->get('plugin')->getPureAll();
        foreach (['activate', 'deactivate', 'destroy'] as $action) {
            $name = $action === 'destroy' ? 'settings.plugins.manage.destroy' : 'settings.plugins.manage.'.$action.'.store';
            $this->postJson(route($name, [], false), [])->assertStatus(422);
        }
        // No uploaded archive means no extraction or background package operation.
        $this->postJson(route('settings.plugins.manage.upload.store', [], false), [])->assertRedirect();
        $this->assertSame($configuration, app('xe.config')->get('plugin')->getPureAll());
        $this->assertFileDoesNotExist($this->directory.'/operations.json');
        $this->assertSame('installed plugin files must not change', file_get_contents(plugins_path('sentinel.txt')));
    }

    public static function authorizedPermissions(): iterable
    {
        yield 'administrator before permission settings' => ['missing', 'admin'];
        yield 'administrator after empty registration' => ['empty', 'admin'];
        yield 'explicit member delegate' => ['allow', 'member'];
        yield 'inherited member delegate' => ['inherit', 'member'];
    }

    private function loginAs(string $actor): void
    {
        $user = new User;
        $user->id = $actor;
        $user->rating = $actor === 'admin' ? Rating::SUPER : Rating::USER;
        $this->actingAs($user);
    }
}
