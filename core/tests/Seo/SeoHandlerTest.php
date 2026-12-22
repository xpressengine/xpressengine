<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Seo;

use Mockery as m;
use ReflectionClass;
use stdClass;
use Xpressengine\Seo\SeoHandler;

class SeoHandlerTest extends \PHPUnit\Framework\TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testImport()
    {
        list($importers, $setting, $translator, $frontend, $presenter) = $this->getMocks();

        $instance = m::mock(SeoHandler::class, [
            $importers,
            $setting,
            $translator,
            $frontend,
            $presenter,
        ])
            ->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $mockItem1 = m::mock('Xpressengine\Seo\SeoUsable');
        $mockItem2 = new stdClass;
        $mockItem3 = new stdClass;

        $instance->shouldReceive('resolveData')->once()->with($mockItem1)->andReturn([
            'type' => 'website',
            'siteName' => 'site name',
            'title' => 'site title',
        ]);

        foreach ($importers as $importer) {
            $importer->shouldReceive('exec')->once()->with([
                'type' => 'website',
                'siteName' => 'site name',
                'title' => 'site title',
            ]);
        }

        $instance->import([
            $mockItem1,
            $mockItem2,
            $mockItem3,
        ]);
    }

    public function testResolveData()
    {
        list($importers, $setting, $translator, $frontend, $presenter) = $this->getMocks();

        $instance = m::mock(SeoHandler::class, [
            $importers,
            $setting,
            $translator,
            $frontend,
            $presenter,
        ])
            ->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $mockImage = $this->createImage('item', 200, 100);

        $mockItem = m::mock('Xpressengine\Seo\SeoUsable');
        $mockItem->shouldReceive('getUrl')->andReturn('http://someurl.com/path/name');
        $mockItem->shouldReceive('getDescription')->andReturn('sample description');
        $mockItem->shouldReceive('getKeyword')->andReturn([
            'test',
            'sample',
        ]);
        $mockItem->shouldReceive('getAuthor')->andReturn('');
        $mockItem->shouldReceive('getImages')->andReturn([$mockImage]);

        $instance->shouldReceive('makeTitle')->once()->with($mockItem)->andReturn('this is sparta!');

        $setting->shouldReceive('get')->once()->with('mainTitle')->andReturn('site name');
        // $setting->shouldReceive('get')->once()->with('description')->andReturn('');
        // $setting->shouldReceive('get')->once()->with('keywords')->andReturn('');

        $translator->shouldReceive('trans')->once()->with('site name')->andReturn('site name');

        $instanceConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $menuItem = new \Xpressengine\Menu\Models\MenuItem;
        $menuItem->setRelation('menuImage', $this->createImage('menu', 120, 60));
        $presenter->shouldReceive('getInstanceConfig')->once()->andReturn($instanceConfig);
        $instanceConfig->shouldReceive('getMenuItem')->once()->andReturn($menuItem);

        $setting->shouldReceive('getSiteImage')->once()->andReturn('/path/to/site/image');

        $data = $this->invokeMethod($instance, 'resolveData', [$mockItem]);

        $this->assertEquals('article', $data['type']);
        $this->assertEquals('site name', $data['siteName']);
        $this->assertEquals('http://someurl.com/path/name', $data['url']);
        $this->assertEquals('this is sparta!', $data['title']);
        $this->assertEquals('sample description', $data['description']);
        $this->assertEquals('test,sample', $data['keywords']);
        $this->assertFalse(isset($data['author']));
        $this->assertEquals(3, count($data['images']));

        $this->assertEquals([
            'url' => '/path/to/item/image',
            'width' => 200,
            'height' => 100,
        ], reset($data['images']));
        $this->assertSame('/path/to/menu/image', $data['images'][1]['url']);
        $this->assertSame('/path/to/site/image', $data['images'][2]['url']);
    }

    public function testMakeTitle()
    {
        list($importers, $setting, $translator, $frontend, $presenter) = $this->getMocks();
        $instance = new SeoHandler($importers, $setting, $translator, $frontend, $presenter);

        $mockItem = m::mock('Xpressengine\Seo\SeoUsable');
        $mockItem->shouldReceive('getTitle')->once()->andReturn('item title');

        $setting->shouldReceive('get')->twice()->with('mainTitle')->andReturn('main title');
        $setting->shouldReceive('get')->once()->with('subTitle')->andReturn('sub title');

        $translator->shouldReceive('trans')->twice()->with('main title')->andReturn('main title');
        $translator->shouldReceive('trans')->once()->with('sub title')->andReturn('sub title');

        $frontend->shouldReceive('output')->with('title')->andReturn('site title');
        $frontend->shouldReceive('title');
        $instanceConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $presenter->shouldReceive('getInstanceConfig')->once()->andReturn($instanceConfig);
        $instanceConfig->shouldReceive('getMenuItem')->once()->andReturnNull();

        $title = $this->invokeMethod($instance, 'makeTitle', [$mockItem]);
        $this->assertEquals('item title | main title', $title);

        $title = $this->invokeMethod($instance, 'makeTitle');
        $this->assertEquals('main title - sub title', $title);
    }

    public function testArticleBrowserTitleIncludesMenuAndDeduplicatesParts()
    {
        foreach ([
            ['Post', 'Board', 'Site', 'Post - Board | Site'],
            ['Board', 'Board', 'Board', 'Board'],
        ] as [$postTitle, $menuTitle, $siteTitle, $expected]) {
            list($importers, $setting, $translator, $frontend, $presenter) = $this->getMocks();
            $instance = new SeoHandler($importers, $setting, $translator, $frontend, $presenter);
            $item = m::mock('Xpressengine\Seo\SeoUsable');
            $item->shouldReceive('getTitle')->once()->andReturn($postTitle);
            $setting->shouldReceive('get')->with('mainTitle')->andReturn($siteTitle);
            $translator->shouldReceive('trans')->with($siteTitle)->andReturn($siteTitle);
            $frontend->shouldReceive('output')->with('title')->andReturn($siteTitle);
            $frontend->shouldReceive('title')->once()->with($expected);
            $config = m::mock('Xpressengine\Config\ConfigEntity');
            $menu = new \Xpressengine\Menu\Models\MenuItem(['title' => $menuTitle]);
            $presenter->shouldReceive('getInstanceConfig')->andReturn($config);
            $config->shouldReceive('getMenuItem')->andReturn($menu);

            $this->assertSame($expected, $this->invokeMethod($instance, 'makeTitle', [$item]));
        }
    }

    public function testMenuTitleOnlyFillsAnOtherwiseEmptyWebsiteTitle()
    {
        list($importers, $setting, $translator, $frontend, $presenter) = $this->getMocks();
        $instance = new SeoHandler($importers, $setting, $translator, $frontend, $presenter);
        $setting->shouldReceive('get')->with('mainTitle')->andReturn('');
        $setting->shouldReceive('get')->with('subTitle')->andReturn('');
        $frontend->shouldReceive('output')->with('title')->andReturn('');
        $frontend->shouldReceive('title')->once()->with('Board');
        $translator->shouldReceive('trans')->with('Board')->andReturn('Board');
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $menu = new \Xpressengine\Menu\Models\MenuItem(['title' => 'Board']);
        $presenter->shouldReceive('getInstanceConfig')->andReturn($config);
        $config->shouldReceive('getMenuItem')->andReturn($menu);

        $this->assertSame('Board', $this->invokeMethod($instance, 'makeTitle'));
    }

    private function createImage(string $path, int $width, int $height): \Xpressengine\Media\Models\Image
    {
        // Keep File's static URL collaborator isolated from the application's models.
        $image = new class extends \Xpressengine\Media\Models\Image {
            protected static $urls;
        };
        $image->forceFill(['disk' => 'local', 'path' => $path, 'filename' => 'image']);
        $meta = new \Xpressengine\Media\Models\Meta\ImageMeta;
        $meta->setRawAttributes(['width' => $width, 'height' => $height]);
        $image->setRelation('meta', $meta);
        $urls = m::mock(\Xpressengine\Storage\UrlMaker::class);
        $urls->shouldReceive('url')->andReturnUsing(
            static fn ($file) => '/path/to/'.$file->getPathname(),
        );
        $image::setUrlMaker($urls);

        return $image;
    }

    private function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }

    private function getMocks()
    {
        return [
            [
                m::mock('Xpressengine\Seo\Importers\AbstractImporter'),
            ],
            m::mock('Xpressengine\Seo\Setting'),
            m::mock('Xpressengine\Translation\Translator'),
            m::mock('Xpressengine\Presenter\Html\FrontendHandler'),
            m::mock('Xpressengine\Presenter\Presenter'),
        ];
    }
}
