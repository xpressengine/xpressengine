<?php

/**
 * Class SiteSelectionTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Console\Commands\XeInstallCommand;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Migrations\SiteMigration;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Theme\Stores\ThemeSelectionStore;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserHandler;

/**
 * Class SiteSelectionTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SiteSelectionTest extends TestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $previous = $_SERVER['APP_RUNNING_IN_CONSOLE'] ?? null;
        $_SERVER['APP_RUNNING_IN_CONSOLE'] = 'false';

        try {
            return parent::createApplication();
        } finally {
            if ($previous === null) {
                unset($_SERVER['APP_RUNNING_IN_CONSOLE']);
            } else {
                $_SERVER['APP_RUNNING_IN_CONSOLE'] = $previous;
            }
        }
    }

    public static function siteUrls(): array
    {
        return [
            [
                'XE.test/',
                'http://xe.test',
                '',
            ],
            [
                'https://XE.test:443/Blog/',
                'https://xe.test/Blog',
                '/Blog',
            ],
            [
                'http://xe.test:8080/xe/',
                'http://xe.test:8080/xe',
                '/xe',
            ],
        ];
    }

    #[DataProvider('siteUrls')]
    public function test_installed_host_selects_matching_site(
        string $input,
        string $url,
        string $path,
    ): void {
        DB::table('site')
            ->where('site_key', 'default')
            ->delete();

        config(['app.url' => XeInstallCommand::normalizeSiteUrl($input)]);

        (new SiteMigration)->installed();

        DB::table('site')
            ->where('site_key', 'default')
            ->update(['site_key' => 'other']);

        DB::table('site')->insert([
            'site_key' => 'default',
            'host' => 'fallback.test',
        ]);

        $this->app->instance('request', Request::create(
            $url.'/posts',
            'GET',
            [],
            [],
            [],
            [
                'SCRIPT_FILENAME' => '/var/www'.$path.'/index.php',
                'SCRIPT_NAME' => $path.'/index.php',
            ],
        ));

        $this->assertSame('other', app(SiteHandler::class)->getCurrentSiteKey());

        $this->app->instance('request', Request::create('https://unregistered.test/'));

        $this->assertSame('default', app(SiteHandler::class)->getCurrentSiteKey());
    }

    public function test_explicit_authority_beats_portless_match(): void
    {
        DB::table('site')->insert([
            [
                'site_key' => 'portless',
                'host' => 'legacy.test',
            ],
            [
                'site_key' => 'explicit',
                'host' => 'legacy.test:8080',
            ],
        ]);

        foreach ([
            8_080 => 'explicit',
            8_081 => 'portless',
        ] as $port => $expected) {
            $this->app->instance('request', Request::create('http://legacy.test:'.$port.'/'));

            $this->assertSame($expected, app(SiteHandler::class)->getCurrentSiteKey());
        }
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_login_and_logout_stay_on_the_requested_host(bool $alternate): void
    {
        $host = DB::table('site')->where('site_key', 'default')->value('host');
        $origin = $alternate ? 'https://unregistered.test' : 'https://'.$host;
        [$user, $credentials] = $this->createMember(User::STATUS_ACTIVATED);

        $this->get($origin.'/auth/login')->assertOk()->assertSee('name="password"', false);
        self::assertSame('default', app(SiteHandler::class)->getCurrentSiteKey());
        $this->post($origin.'/auth/login', $credentials + ['_token' => csrf_token()])
            ->assertRedirect($origin.'/');
        $this->assertAuthenticatedAs($user);

        if ($alternate) {
            $this->get($origin.'/auth/confirm')->assertNotFound();
            $this->get($origin.'/user')->assertNotFound();
            $this->post($origin.'/user/settings/name', ['_token' => csrf_token()])->assertNotFound();
            $this->assertAuthenticatedAs($user);
        }

        $this->get($origin.'/auth/logout')->assertRedirect($origin);
        $this->assertGuest();
        self::assertSame($host, DB::table('site')->where('site_key', 'default')->value('host'));
    }

    #[TestWith([User::STATUS_PENDING_ADMIN])]
    #[TestWith([User::STATUS_PENDING_EMAIL])]
    public function test_pending_login_notice_is_available_once_on_an_alternate_host(string $notice): void
    {
        [, $credentials] = $this->createMember($notice);
        $origin = 'https://unregistered.test';
        $url = $origin.'/auth/'.$notice;
        $this->get($origin.'/auth/login')->assertOk();
        $this->post($origin.'/auth/login', $credentials + ['_token' => csrf_token()])
            ->assertRedirect($url)->assertSessionHas($notice);
        $this->assertGuest();
        $this->get($url)->assertOk();
        $this->get($url)->assertRedirect($origin);
    }

    public function test_alternate_host_cannot_register_or_reset_an_account(): void
    {
        $origin = 'https://unregistered.test';
        $this->get($origin.'/auth/login')->assertOk();

        foreach (['register', 'reset', 'password'] as $path) {
            $this->get($origin.'/auth/'.$path)->assertNotFound();
            $this->post($origin.'/auth/'.$path, ['_token' => csrf_token()])->assertNotFound();
        }
        $this->get($origin.'/auth/approve_email')->assertNotFound();
        $this->get($origin.'/auth/confirm')->assertRedirect($origin.'/auth/login');
    }

    public function test_account_mail_uses_the_registered_host_after_an_alternate_host_login_request(): void
    {
        [$user] = $this->createMember(User::STATUS_ACTIVATED);
        $this->get('https://unregistered.test/auth/login')->assertOk();
        $host = DB::table('site')->where('site_key', 'default')->value('host');
        $origin = parse_url(config('app.url'), PHP_URL_SCHEME).'://'.$host;
        $mail = (object) ['address' => $user->email, 'display_name' => $user->display_name, 'confirmation_code' => 'example'];

        foreach ([
            ['password', 'password', ['user' => $user, 'token' => 'example']],
            ['register_email_approve', 'approve_email', ['mail' => $mail, 'token' => (object) ['id' => 'example']]],
            ['add-email', 'confirm', ['mail' => $mail]],
        ] as [$view, $path, $data]) {
            $html = view('emails.'.$view, $data)->render();
            self::assertStringContainsString('href="'.$origin.'/auth/'.$path.'?', $html);
            self::assertStringNotContainsString('unregistered.test/auth/', $html);
        }
    }

    public function test_unknown_host_requires_default_site(): void
    {
        DB::table('site')
            ->where('site_key', 'default')
            ->delete();

        $sites = app(SiteHandler::class);
        $this->assertNotNull($sites->getCurrentSite());

        try {
            $this->app->instance('request', Request::create('https://unregistered.test/'));
            self::fail('The previous site must not be used for an unknown host.');
        } catch (NotFoundHttpException) {
            self::assertNull($sites->getCurrentSite());
        }

        DB::table('site')->insert(['site_key' => 'next', 'host' => 'next.test']);
        $this->app->instance('request', Request::create('https://next.test/'));
        self::assertSame('next', $sites->getCurrentSiteKey());
    }

    public function test_consecutive_requests_do_not_share_rendering_or_route_state(): void
    {
        DB::table('site')->insert([
            ['site_key' => 'site-a', 'host' => 'a.test'],
            ['site_key' => 'site-b', 'host' => 'b.test'],
        ]);
        DB::table('instance_route')->insert([
            'instance_id' => 'post-a',
            'module' => 'board',
            'url' => 'posts',
            'menu_id' => 'menu-a',
            'site_key' => 'site-a',
        ]);

        $sites = app(SiteHandler::class);
        $frontend = app(FrontendHandler::class);
        $presenter = app(Presenter::class);
        $theme = app(ThemeSelectionStore::class);
        $instance = InstanceConfig::instance();
        $validator = Route::getValidators()['module'];

        $article = Request::create('https://a.test/posts/1');
        $this->app->instance('request', $article);
        self::assertSame('post-a', $validator->getInstanceRoute($article)?->instance_id);
        $instance->setInstanceId('post-a');
        $instance->addSelectedInstanceId('post-a');
        $theme->select('theme/a@blue.0');
        $frontend->title('Only A');
        $frontend->css('/only-a.css')->load();
        $frontend->js('/only-a.js')->load();
        $frontend->meta()->name('description')->content('Only A')->load();
        $presenter->share('private', 'article');
        $presenter->setId('article');
        $presenter->setData(['site' => 'a']);
        $presenter->widgetParsing(false);

        // The HTTP kernel binds the same object a second time before routing.
        $this->app->instance('request', $article);
        self::assertSame('Only A', $frontend->output('title'));
        self::assertStringContainsString('only-a.css', $frontend->output('css'));
        self::assertStringContainsString('only-a.js', $frontend->output('js'));
        self::assertStringContainsString('Only A', $frontend->output('meta'));
        self::assertSame('theme/a@blue.0', $theme->selectedThemeIdentifier());
        self::assertSame('post-a', $instance->getInstanceId());

        DB::table('instance_route')->where('instance_id', 'post-a')->delete();

        foreach (['https://b.test/', 'https://b.test/settings', 'https://a.test/posts', 'https://a.test/missing'] as $url) {
            $request = Request::create($url);
            $this->app->instance('request', $request);
            self::assertSame($request->getHost() === 'a.test' ? 'site-a' : 'site-b', $sites->getCurrentSiteKey());
            self::assertSame($request, $presenter->getRequest());
            self::assertNull($presenter->getId());
            self::assertNull($presenter->getSkinTargetId());
            self::assertFalse($presenter->getIsSettings());
            self::assertSame(Presenter::RENDER_ALL, $presenter->getRenderType());
            self::assertTrue($presenter->isWidgetParsing());
            self::assertSame([], $presenter->getShared());
            self::assertSame([], $presenter->getData());
            self::assertNull($instance->getInstanceId());
            self::assertSame([], $instance->getSelectedInstanceIds());
            self::assertNull($theme->selectedThemeIdentifier());
            self::assertNull($validator->getInstanceRoute($request));

            foreach (['title', 'css', 'js', 'meta'] as $tag) {
                self::assertSame('', $frontend->output($tag));
            }

            if ($request->is('settings')) {
                $presenter->setSettingsSkinTargetId('settings');
                $presenter->htmlRenderPopup();
                $frontend->title('Admin only');
                $frontend->js('/admin.js')->load();
            }
        }
    }

    /**
     * @return array{User, array{email: string, password: string}}
     */
    private function createMember(string $status): array
    {
        $name = 'member'.Str::lower(Str::random(10));
        $credentials = ['email' => $name.'@example.org', 'password' => 'Login!47Secure'];
        $user = app(UserHandler::class)->create($credentials + [
            'login_id' => $name,
            'display_name' => $name,
            'status' => $status,
        ]);

        return [$user, $credentials];
    }
}
