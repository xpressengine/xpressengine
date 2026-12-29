<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Seo\Renderers\BasicRenderer;
use Xpressengine\Seo\SeoMetadata;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Rating;

final class LocalizedSeoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_canonical_uses_current_language_and_alternates_use_the_content_url(): void
    {
        config(['xe.lang.locales' => ['ko', 'en_US'], 'xe.lang.locale_type' => 'route']);
        $translator = app(Translator::class);
        $translator->setLocales(['ko', 'en_US']);
        $translator->setLocale('en_US');
        $frontend = app(FrontendHandler::class);
        $request = Request::create('https://example.test/en_US/old');
        $renderer = new BasicRenderer($frontend, $request, app('url'));
        $renderer->exec(new SeoMetadata(url: '/news?page=2&tag=food&_s=secret'));

        $html = $frontend->output('html', 'head.prepend');
        self::assertStringContainsString('rel="canonical" href="https://example.test/en_US/news?page=2&amp;tag=food"', $html);
        self::assertStringContainsString('hreflang="en-US" href="https://example.test/en_US/news?page=2&amp;tag=food"', $html);
        self::assertStringContainsString('hreflang="ko" href="https://example.test/ko/news?page=2&amp;tag=food"', $html);
        self::assertStringContainsString('hreflang="x-default" href="https://example.test/ko/news?page=2&amp;tag=food"', $html);
    }

    #[TestWith([''])]
    #[TestWith(['/public-news'])]
    public function test_sitemap_only_lists_guest_visible_module_routes_with_reciprocal_alternates(string $base): void
    {
        config(['xe.lang.locales' => ['ko', 'en'], 'xe.lang.locale_type' => 'route']);
        $site = app(SiteHandler::class)->getCurrentSiteKey();
        $permissions = app(PermissionHandler::class);
        $menus = app(MenuHandler::class);
        $menu = 'dc837b42';
        DB::table('menu')->insert(['id' => $menu, 'title' => 'News', 'site_key' => $site]);
        $permissions->register($menu, $menus->getDefaultGrant(), $site);

        foreach (['eac00001' => 'public-news', 'eac00002' => 'member-news', 'eac00003' => 'api', 'eac00004' => 'hidden-news'] as $id => $path) {
            DB::table('menu_item')->insert([
                'id' => $id, 'menu_id' => $menu, 'site_key' => $site, 'title' => $path,
                'url' => $path, 'target' => '_self', 'type' => 'board', 'activated' => 1,
            ]);
            DB::table('instance_route')->insert([
                'instance_id' => $id, 'module' => 'board', 'url' => $path, 'menu_id' => $menu, 'site_key' => $site,
            ]);
            $grant = $menus->getDefaultGrant();

            if ($path === 'member-news') {
                $grant->setActionOption('access', 'rating', Rating::USER);
            } elseif ($path === 'hidden-news') {
                $grant->setActionOption('visible', 'rating', Rating::USER);
            }
            $permissions->register($menu.'.'.$id, $grant, $site);
        }

        $root = request()->root().$base;
        $response = $this->withServerVariables([
            'SCRIPT_NAME' => $base.'/index.php',
            'SCRIPT_FILENAME' => '/public'.$base.'/index.php',
        ])->get($root.'/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        self::assertNotFalse($xml);
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->registerXPathNamespace('x', 'http://www.w3.org/1999/xhtml');

        foreach (['ko', 'en'] as $locale) {
            $loc = $root.'/'.$locale.'/public-news';
            $entry = '//s:url[s:loc="'.$loc.'"]';
            self::assertCount(1, $xml->xpath($entry));

            foreach (['ko' => 'ko', 'en' => 'en', 'x-default' => 'ko'] as $language => $target) {
                $href = $root.'/'.$target.'/public-news';
                self::assertCount(1, $xml->xpath($entry.'/x:link[@hreflang="'.$language.'" and @href="'.$href.'"]'));
            }
        }
        $response->assertDontSee('member-news')->assertDontSee('hidden-news')->assertDontSee('/api');
    }
}
