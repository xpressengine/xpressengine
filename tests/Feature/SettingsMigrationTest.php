<?php

/**
 * Class SettingsMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\DB;
use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\CoreMigrationTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Repositories\CacheDecorator;
use Xpressengine\Config\Repositories\DatabaseRepository as ConfigRepository;
use Xpressengine\Migrations\ConfigMigration;
use Xpressengine\Migrations\CounterMigration;
use Xpressengine\Migrations\DocumentMigration;
use Xpressengine\Migrations\DynamicFieldMigration;
use Xpressengine\Migrations\MediaLibraryMigration;
use Xpressengine\Migrations\MenuMigration;
use Xpressengine\Migrations\PermissionMigration;
use Xpressengine\Migrations\PluginMigration;
use Xpressengine\Migrations\SettingsMigration;
use Xpressengine\Migrations\SkinMigration;
use Xpressengine\Migrations\ThemeMigration;
use Xpressengine\Migrations\UserMigration;

/**
 * Class SettingsMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class SettingsMigrationTest extends CoreMigrationTestCase
{
    #[DataProvider('engines')]
    public function test_install_preserves_site_settings(string $engine): void
    {
        $this->useEngine($engine);

        $migration = new ConfigMigration();
        $migration->install();

        $manager = new ConfigManager(
            new ConfigRepository($this->connection),
        );

        $manager->add('display', [], 'default');
        $manager->add('display', ['enabled' => false], 'tenant');

        $migration->install();

        $this->assertSame([], $this->siteConfig('default', 'display'));
        $this->assertSame(['enabled' => false], $this->siteConfig('tenant', 'display'));
    }

    #[DataProvider('engines')]
    public function test_captcha_keeps_keys_and_deduplicates_blocks(string $engine): void
    {
        $this->useEngine($engine);

        $migration = new ConfigMigration();
        $migration->install();

        $manager = new ConfigManager(
            new CacheDecorator(
                new ConfigRepository($this->connection),
                new CacheRepository(new ArrayStore()),
            ),
        );

        $this->app->instance(ConfigManager::class, $manager);

        $manager->add(
            'captcha',
            [
                'driver' => 'google',
                'note' => 'keep',
                'apis' => [
                    'google' => [
                        'siteKey' => 'canonical-site',
                        'secretKey' => 'canonical-secret',
                    ],
                ],
                'google' => [
                    'secret' => 'active-legacy-secret',
                ],
            ],
            'default',
        );

        $manager->add(
            'captcha',
            [
                'driver' => 'custom',
                'custom' => [
                    'siteKey' => 'tenant-site',
                    'apiSecret' => 'tenant-secret',
                ],
                'plugin' => [
                    'siteKey' => 'plugin-site',
                    'secret' => 'plugin-secret',
                ],
            ],
            'tenant',
        );

        $manager->add(
            'unrelated',
            [
                'google' => [
                    'secret' => 'unrelated',
                ],
            ],
            'tenant',
        );

        $manager->get(
            'captcha',
            siteKey: 'default',
        );

        $manager->get(
            'captcha',
            siteKey: 'tenant',
        );

        $this->assertFalse($migration->checkUpdated());

        $migration->update();

        $default = $manager->get(
            'captcha',
            siteKey: 'default',
        )->getPureAll();

        $tenant = $manager->get(
            'captcha',
            siteKey: 'tenant',
        )->getPureAll();

        $this->assertSame('google', $default['driver']);
        $this->assertSame('keep', $default['note']);

        $this->assertSame(
            [
                'siteKey' => 'canonical-site',
                'secretKey' => 'active-legacy-secret',
            ],
            $default['apis']['google'],
        );

        $this->assertArrayNotHasKey('google', $default);
        $this->assertSame('tenant-secret', $tenant['apis']['custom']['apiSecret']);

        $this->assertSame(
            [
                'siteKey' => 'plugin-site',
                'secret' => 'plugin-secret',
            ],
            $tenant['apis']['plugin'],
        );

        foreach (['custom', 'plugin'] as $name) {
            $this->assertArrayNotHasKey($name, $tenant);
        }

        $this->assertSame(
            'unrelated',
            $manager->getVal(
                'unrelated.google',
                siteKey: 'tenant',
            )['secret'],
        );

        $this->assertTrue($migration->checkUpdated());

        $before = $this->rows(['config']);

        $migration->update();

        $this->assertSame($before, $this->rows(['config']));
    }

    #[DataProvider('engines')]
    public function test_invalid_captcha_json_rolls_back_all_sites(string $engine): void
    {
        $this->useEngine($engine);

        $migration = new ConfigMigration();
        $migration->install();

        $manager = new ConfigManager(
            new CacheDecorator(
                new ConfigRepository($this->connection),
                new CacheRepository(new ArrayStore()),
            ),
        );

        $this->app->instance(ConfigManager::class, $manager);

        $manager->add(
            'captcha',
            [
                'driver' => 'google',
                'google' => [
                    'siteKey' => 'old-site',
                    'secret' => 'old-secret',
                ],
            ],
            'default',
        );

        DB::table('config')->insert([
            'site_key' => 'tenant',
            'name' => 'captcha',
            'vars' => '{invalid',
        ]);

        $before = $this->rows(['config']);

        $this->expectException(JsonException::class);

        try {
            $migration->update();
        } finally {
            $this->assertSame($before, $this->rows(['config']));
            $this->assertSame(
                'old-secret',
                $manager->getVal(
                    'captcha.google',
                    siteKey: 'default',
                )['secret'],
            );
        }
    }

    #[DataProvider('engines')]
    public function test_seeds_preserve_site_specific_values(string $engine): void
    {
        $this->useEngine($engine);

        (new ConfigMigration())->install();
        (new PermissionMigration())->install();

        $migrations = [
            new CounterMigration(),
            new DocumentMigration(),
            new DynamicFieldMigration(),
            new PluginMigration(),
            new SettingsMigration(),
            new SkinMigration(),
            new MenuMigration(),
            new ThemeMigration(),
            new UserMigration(),
            new MediaLibraryMigration(),
        ];

        foreach (['default', 'tenant'] as $site) {
            foreach ($migrations as $migration) {
                $migration->installed($site);
            }
        }

        DB::table('config')
            ->where('site_key', 'tenant')
            ->where('name', 'user.register')
            ->update(['vars' => '{"joinable":false,"password_rules":"min:20"}']);

        DB::table('config')
            ->where('site_key', 'default')
            ->where('name', 'media_library')
            ->update(['vars' => '{"file":{"dimensions":{"MAX":{"width":123}}}}']);

        DB::table('permissions')
            ->where('site_key', 'tenant')
            ->where('name', 'settings')
            ->update(['grants' => '{"edit":{"user":["owner"]}}']);

        $before = $this->rows(['config', 'permissions']);

        foreach (['default', 'tenant'] as $site) {
            foreach ($migrations as $migration) {
                $migration->installed($site);
            }
        }

        $this->assertSame($before, $this->rows(array_keys($before)));

        $registration = $this->siteConfig('default', 'user.register');

        $this->assertTrue($registration['joinable']);

        $this->assertSame(
            'min:6|alpha|numeric|special_char',
            $registration['password_rules'],
        );

        $themeCount = DB::table('config')
            ->where('name', 'theme.settings.theme/together@together')
            ->count();

        $this->assertSame(1, $themeCount);

        $plugin = $this->siteConfig('tenant', 'plugin');

        $this->assertSame(
            'storage/framework/.composer',
            $plugin['composer_home'],
        );
    }

    private function siteConfig(string $siteKey, string $name): array
    {
        $vars = DB::table('config')
            ->where('site_key', $siteKey)
            ->where('name', $name)
            ->value('vars');

        return json_decode($vars, true, 512, JSON_THROW_ON_ERROR);
    }
}
