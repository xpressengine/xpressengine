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
use App\Providers\SiteServiceProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Migrations\SiteMigration;
use Xpressengine\Site\SiteHandler;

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

        (new SiteMigration())->installed();

        DB::table('site')
            ->where('site_key', 'default')
            ->update(['site_key' => 'other']);

        DB::table('site')->insert([
            'site_key' => 'default',
            'host' => 'fallback.test',
        ]);

        $provider = new SiteServiceProvider($this->app);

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

        $provider->boot();

        $this->assertSame('other', app(SiteHandler::class)->getCurrentSiteKey());

        $this->app->instance('request', Request::create('https://unregistered.test/'));

        $provider->boot();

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

        $provider = new SiteServiceProvider($this->app);

        foreach ([
            8_080 => 'explicit',
            8_081 => 'portless',
        ] as $port => $expected) {
            $this->app->instance('request', Request::create('http://legacy.test:'.$port.'/'));

            $provider->boot();

            $this->assertSame($expected, app(SiteHandler::class)->getCurrentSiteKey());
        }
    }

    public function test_unknown_host_requires_default_site(): void
    {
        DB::table('site')
            ->where('site_key', 'default')
            ->delete();

        $this->app->instance('request', Request::create('https://unregistered.test/'));

        $this->expectException(NotFoundHttpException::class);

        (new SiteServiceProvider($this->app))->boot();
    }
}
