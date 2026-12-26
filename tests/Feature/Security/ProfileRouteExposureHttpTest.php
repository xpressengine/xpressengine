<?php

/**
 * Class ProfileRouteExposureHttpTest
 *
 * @category    Feature
 * @package     Tests\Feature\Security
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Bootstrappers\LoadConfiguration;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Mockery;
use Mockery\MockInterface;
use PDO;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Http\Request as XeRequest;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Migrations\SettingsMigration;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\User\Repositories\UserRepositoryInterface;

/**
 * Class ProfileRouteExposureHttpTest
 *
 * @category    Feature
 * @package     Tests\Feature\Security
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ProfileRouteExposureHttpTest extends TestCase
{
    private const string OWNER_USER_ID = 'owner-user-a';

    private const string OWNER_DISPLAY_NAME = 'Owner Alpha';

    private const string TARGET_USER_ID = 'target-user-b';

    private const string TARGET_DISPLAY_NAME = 'Target User';

    private const string ADMIN_USER_ID = 'admin-user-c';

    private const string ADMIN_DISPLAY_NAME = 'Admin User';

    private string $databasePath;

    public function createApplication()
    {
        $this->databasePath = tempnam(sys_get_temp_dir(), 'xe-profile-security-');

        $this->configureTestingDatabaseEnvironment();
        $this->createBootstrapDatabase();

        $app = require __DIR__.'/../../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app): void {
            $app['config']->set([
                'database.default' => 'sqlite',
                'database.connections.sqlite' => [
                    'driver' => 'sqlite',
                    'url' => null,
                    'database' => $this->databasePath,
                    'prefix' => '',
                    'foreign_key_constraints' => true,
                ],
                'cache.default' => 'array',
                'session.driver' => 'array',
                'queue.default' => 'sync',
            ]);
        });

        /** @var ThemeHandler&MockInterface $themeHandler */
        $themeHandler = Mockery::mock(ThemeHandler::class);
        $themeHandler->shouldReceive('selectSiteTheme')->andReturnNull();

        $site = new Site([
            'site_key' => 'default',
            'host' => 'localhost',
        ]);

        /** @var SiteHandler&MockInterface $sites */
        $sites = Mockery::mock(SiteHandler::class);
        $sites->shouldReceive('findBy', 'getCurrentSite')
            ->andReturn($site);
        $sites->shouldReceive('setCurrentSite')->with($site);
        $sites->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $sites->shouldReceive('getHomeInstanceId')->andReturnNull();
        $sites->shouldReceive('getSiteConfig')
            ->andReturn(new ConfigEntity());

        $items = Mockery::mock();
        $items->shouldReceive('fetchByUrl')->andReturn(collect());
        $items->shouldReceive('find')->andReturnNull();

        /** @var MenuHandler&MockInterface $menus */
        $menus = Mockery::mock(MenuHandler::class);
        $menus->shouldReceive('items')->andReturn($items);

        $app->afterBootstrapping(RegisterProviders::class, static function ($app) use (
            $sites,
            $menus,
            $themeHandler
        ): void {
            $app->instance(SiteHandler::class, $sites);
            $app->instance(MenuHandler::class, $menus);
            $app->instance(ThemeHandler::class, $themeHandler);
        });

        $app->make(Kernel::class)->bootstrap(true);

        return $app;
    }

    public function test_owner_can_update_own_profile_via_route(): void
    {
        VerifyCsrfToken::setExcept('@*');

        $owner = $this->app[UserRepositoryInterface::class]->find(self::OWNER_USER_ID);
        $this->app['auth']->login($owner);

        $response = $this->handleXeRequest(
            XeRequest::create(
                '/@'.self::OWNER_USER_ID,
                'POST',
                [
                    'display_name' => 'Owner Alpha Updated',
                    'introduction' => 'updated-by-owner',
                ],
            ),
        );

        self::assertSame(302, $response->getStatusCode(), $response->getContent());
        self::assertStringContainsString(
            '/@'.self::OWNER_USER_ID,
            (string) $response->headers->get('location'),
        );

        $row = $this->fetchUserRow(self::OWNER_USER_ID);

        self::assertSame('Owner Alpha Updated', $row['display_name']);
        self::assertSame('updated-by-owner', $row['introduction']);
    }

    public function test_owner_updates_profile_via_display_name_alias(): void
    {
        VerifyCsrfToken::setExcept('@*');

        $owner = $this->app[UserRepositoryInterface::class]->find(self::OWNER_USER_ID);
        $this->app['auth']->login($owner);

        $response = $this->handleXeRequest(
            XeRequest::create(
                '/@'.rawurlencode(self::OWNER_DISPLAY_NAME),
                'POST',
                [
                    'display_name' => 'Owner Alpha Alias Updated',
                    'introduction' => 'updated-by-alias',
                ],
            ),
        );

        self::assertSame(302, $response->getStatusCode(), $response->getContent());
        self::assertStringContainsString(
            '/@'.self::OWNER_USER_ID,
            (string) $response->headers->get('location'),
        );

        $row = $this->fetchUserRow(self::OWNER_USER_ID);

        self::assertSame('Owner Alpha Alias Updated', $row['display_name']);
        self::assertSame('updated-by-alias', $row['introduction']);
    }

    public function test_guest_cannot_update_other_profile_via_route(): void
    {
        VerifyCsrfToken::setExcept('@*');

        $input = [
            'display_name' => 'Guest Attempt',
            'introduction' => 'guest-attempt',
        ];

        $response = $this->handleXeRequest(
            XeRequest::create('/@'.self::TARGET_USER_ID, 'POST', $input),
        );

        self::assertSame(302, $response->getStatusCode(), $response->getContent());
        self::assertSame(route('login'), $response->headers->get('Location'));

        $response = $this->handleXeRequest(
            XeRequest::create(
                '/@'.self::TARGET_USER_ID,
                'POST',
                $input,
                server: ['HTTP_ACCEPT' => 'application/json'],
            ),
        );

        self::assertSame(401, $response->getStatusCode(), $response->getContent());

        $row = $this->fetchUserRow(self::TARGET_USER_ID);

        self::assertSame('Target User', $row['display_name']);
        self::assertSame('target-introduction', $row['introduction']);
    }

    public function test_admin_can_update_other_profile_via_route(): void
    {
        VerifyCsrfToken::setExcept('@*');

        // Admin login writes the audit log before the profile request is dispatched.
        (new SettingsMigration())->install();
        $admin = $this->app[UserRepositoryInterface::class]->find(self::ADMIN_USER_ID);
        $this->app['auth']->login($admin);

        $response = $this->handleXeRequest(
            XeRequest::create(
                '/@'.rawurlencode(self::TARGET_DISPLAY_NAME),
                'POST',
                [
                    'display_name' => 'Target User Updated by Admin',
                    'introduction' => 'admin-updated',
                ],
            ),
        );

        self::assertSame(302, $response->getStatusCode(), $response->getContent());
        self::assertStringContainsString(
            '/@'.self::TARGET_USER_ID,
            (string) $response->headers->get('location'),
        );

        $row = $this->fetchUserRow(self::TARGET_USER_ID);

        self::assertSame('Target User Updated by Admin', $row['display_name']);
        self::assertSame('admin-updated', $row['introduction']);
    }

    protected function tearDown(): void
    {
        VerifyCsrfToken::unsetExcept('@*');

        if (isset($this->databasePath) && file_exists($this->databasePath)) {
            @unlink($this->databasePath);
        }

        parent::tearDown();
    }

    private function handleXeRequest(XeRequest $request)
    {
        $kernel = $this->app->make(HttpKernel::class);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return $response;
    }

    private function fetchUserRow(string $userId): array
    {
        $pdo = new PDO('sqlite:'.$this->databasePath);
        $statement = $pdo->prepare(
            'SELECT id, display_name, introduction FROM user WHERE id = :id',
        );

        $statement->execute(['id' => $userId]);

        return $statement->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function configureTestingDatabaseEnvironment(): void
    {
        putenv('APP_ENV=testing');
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        putenv('APP_DEBUG=true');
        putenv('DB_CONNECTION=sqlite');
        putenv('DB_DATABASE='.$this->databasePath);
        putenv('CACHE_DRIVER=array');
        putenv('SESSION_DRIVER=array');
        putenv('QUEUE_CONNECTION=sync');
        putenv('QUEUE_DRIVER=sync');

        $_ENV['APP_ENV'] = 'testing';
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_ENV['APP_DEBUG'] = 'true';
        $_ENV['DB_CONNECTION'] = 'sqlite';
        $_ENV['DB_DATABASE'] = $this->databasePath;
        $_ENV['CACHE_DRIVER'] = 'array';
        $_ENV['SESSION_DRIVER'] = 'array';
        $_ENV['QUEUE_CONNECTION'] = 'sync';
        $_ENV['QUEUE_DRIVER'] = 'sync';

        $_SERVER['APP_ENV'] = 'testing';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_DEBUG'] = 'true';
        $_SERVER['DB_CONNECTION'] = 'sqlite';
        $_SERVER['DB_DATABASE'] = $this->databasePath;
    }

    private function createBootstrapDatabase(): void
    {
        $pdo = new PDO('sqlite:'.$this->databasePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec(
            'CREATE TABLE config ('
            .'site_key TEXT NOT NULL, name TEXT NOT NULL, vars TEXT NOT NULL DEFAULT "", '
            .'PRIMARY KEY (site_key, name))',
        );

        $pdo->exec(
            'CREATE TABLE site ('
            .'site_key TEXT NOT NULL PRIMARY KEY, host TEXT NOT NULL, created_at TEXT NULL, '
            .'updated_at TEXT NULL)',
        );

        $pdo->exec(
            'CREATE TABLE user ('
            .'id TEXT NOT NULL PRIMARY KEY, display_name TEXT NOT NULL, email TEXT NULL, '
            .'login_id TEXT NOT NULL, password TEXT NULL, '
            .'rating TEXT NOT NULL DEFAULT "user", status TEXT NOT NULL, '
            .'introduction TEXT NULL, profile_image_id TEXT NULL, remember_token TEXT NULL, '
            .'login_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL, '
            .'password_updated_at TEXT NULL)',
        );

        $configInsert = $pdo->prepare(
            'INSERT INTO config (site_key, name, vars) VALUES (:site_key, :name, :vars)',
        );

        foreach ([
            [
                'site_key' => 'default',
                'name' => 'user.register',
                'vars' => json_encode(
                    [
                        'display_name_caption' => 'display_name',
                        'use_display_name' => true,
                        'display_name_unique' => true,
                        'dynamic_fields' => false,
                    ],
                    JSON_THROW_ON_ERROR,
                ),
            ],
            [
                'site_key' => 'default',
                'name' => 'user.common',
                'vars' => json_encode(
                    [
                        'guard_forced' => false,
                        'webmasterEmail' => '',
                        'webmasterName' => '',
                    ],
                    JSON_THROW_ON_ERROR,
                ),
            ],
            [
                'site_key' => 'default',
                'name' => 'theme.setting.siteTheme.desktop',
                'vars' => json_encode(
                    'theme/xpressengine@blank',
                    JSON_THROW_ON_ERROR,
                ),
            ],
            [
                'site_key' => 'default',
                'name' => 'theme.setting.siteTheme.mobile',
                'vars' => json_encode(
                    'theme/xpressengine@blank',
                    JSON_THROW_ON_ERROR,
                ),
            ],
            [
                'site_key' => 'default',
                'name' => 'site',
                'vars' => json_encode([], JSON_THROW_ON_ERROR),
            ],
        ] as $config) {
            $configInsert->execute($config);
        }

        $pdo->prepare(
            'INSERT INTO site (site_key, host, created_at, updated_at) VALUES (:site_key, :host, NULL, NULL)',
        )
            ->execute([
                'site_key' => 'default',
                'host' => 'localhost',
            ]);

        $userInsert = $pdo->prepare(
            'INSERT INTO user ('
            .'id, display_name, email, login_id, password, rating, status, introduction, '
            .'profile_image_id, remember_token, login_at, created_at, updated_at, '
            .'password_updated_at) VALUES (:id, :display_name, NULL, :login_id, NULL, '
            .':rating, :status, :introduction, NULL, NULL, NULL, NULL, NULL, NULL)',
        );

        $userInsert->execute([
            'id' => self::OWNER_USER_ID,
            'display_name' => 'Owner Alpha',
            'login_id' => 'owner-alpha',
            'rating' => 'user',
            'status' => 'activated',
            'introduction' => 'owner-introduction',
        ]);

        $userInsert->execute([
            'id' => self::TARGET_USER_ID,
            'display_name' => 'Target User',
            'login_id' => 'target-user',
            'rating' => 'user',
            'status' => 'activated',
            'introduction' => 'target-introduction',
        ]);

        $userInsert->execute([
            'id' => self::ADMIN_USER_ID,
            'display_name' => self::ADMIN_DISPLAY_NAME,
            'login_id' => 'admin-user',
            'rating' => 'super',
            'status' => 'activated',
            'introduction' => 'admin-introduction',
        ]);
    }
}
