<?php

namespace Xpressengine\Tests\Seo;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Seo\Importers\AbstractImporter;
use Xpressengine\Seo\Importers\StructuredDataImporter;

class StructuredDataImporterTest extends TestCase
{
    public function testStructuredDataCannotCloseItsScriptElement(): void
    {
        $previousApp = Container::getInstance();
        $previousUrls = AbstractImporter::getUrlGenerator();
        $app = new class extends Container {
            public function getLocale() { return 'en'; }
        };
        $app->instance('config', new Repository(['app' => ['name' => 'Site', 'url' => 'https://example.test']]));
        Container::setInstance($app);
        $urls = m::mock(UrlGenerator::class);
        $urls->shouldReceive('to')->with('')->andReturn('https://example.test');
        AbstractImporter::setUrlGenerator($urls);
        $frontend = m::mock(FrontendHandler::class);
        $title = '</script><img src=x onerror=alert(1)>';
        $frontend->shouldReceive('html')->once()->with('structured-data')->andReturnSelf();
        $frontend->shouldReceive('content')->once()->with(m::on(function ($content) use ($title) {
            self::assertStringNotContainsString('</script><img', $content);
            $json = substr($content, strlen('<script type="application/ld+json">'), -strlen('</script>'));
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            self::assertSame($title, $data['name']);
            self::assertSame('Article', $data['@type']);
            return true;
        }))->andReturnSelf();
        $frontend->shouldReceive('appendTo')->with('head')->andReturnSelf();
        $frontend->shouldReceive('load')->once();

        try {
            (new StructuredDataImporter($frontend, Request::create('https://example.test/post')))
                ->exec(['title' => $title, 'type' => 'article', 'siteName' => 'Site']);
        } finally {
            Container::setInstance($previousApp);
            if ($previousUrls !== null) {
                AbstractImporter::setUrlGenerator($previousUrls);
            } else {
                $property = new \ReflectionProperty(AbstractImporter::class, 'urlGenerator');
                $property->setValue(null, null);
            }
            m::close();
        }
    }
}
