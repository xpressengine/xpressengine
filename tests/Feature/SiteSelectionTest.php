<?php

namespace Tests\Feature;

use App\Console\Commands\XeInstall;
use App\Providers\SiteServiceProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Migrations\SiteMigration;

class SiteSelectionTest extends TestCase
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
            ['XE.test/', 'http://xe.test', ''],
            ['https://XE.test:443/Blog/', 'https://xe.test/Blog', '/Blog'],
            ['http://xe.test:8080/xe/', 'http://xe.test:8080/xe', '/xe'],
        ];
    }

    #[DataProvider('siteUrls')]
    public function testInstalledHostSelectsTheRightSiteInsteadOfFallingBack(string $input, string $url, string $path): void
    {
        DB::table('site')->where('site_key', 'default')->delete();
        config(['app.url' => XeInstall::normalizeSiteUrl($input)]);
        (new SiteMigration)->installed();
        DB::table('site')->where('site_key', 'default')->update(['site_key' => 'other']);
        DB::table('site')->insert(['site_key' => 'default', 'host' => 'fallback.test']);

        $provider = new SiteServiceProvider($this->app);
        $this->app->instance('request', Request::create($url.'/posts', 'GET', [], [], [], [
            'SCRIPT_FILENAME' => '/var/www'.$path.'/index.php',
            'SCRIPT_NAME' => $path.'/index.php',
        ]));
        $provider->boot();
        $this->assertSame('other', app('xe.site')->getCurrentSiteKey());

        $this->app->instance('request', Request::create('https://unregistered.test/'));
        $provider->boot();
        $this->assertSame('default', app('xe.site')->getCurrentSiteKey());
    }

    public function testUnknownHostWithoutDefaultSiteDoesNotServeAnotherSite(): void
    {
        DB::table('site')->where('site_key', 'default')->delete();
        $this->app->instance('request', Request::create('https://unregistered.test/'));
        $this->expectException(NotFoundHttpException::class);
        (new SiteServiceProvider($this->app))->boot();
    }
}
