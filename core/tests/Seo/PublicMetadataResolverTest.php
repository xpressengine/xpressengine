<?php

/**
 * Class PublicMetadataResolverTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Seo;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Media\MediaManager;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Seo\Resolvers\PublicMetadataResolver;
use Xpressengine\Seo\SeoSetting;
use Xpressengine\Seo\SeoUsable;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;
use Xpressengine\Translation\Translator;

/**
 * Class PublicMetadataResolverTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PublicMetadataResolverTest extends TestCase
{
    public function test_missing_menu_item_uses_frontend_title(): void
    {
        $siteHandler = $this->createMock(SiteHandler::class);
        $presenter = $this->createMock(Presenter::class);
        $mediaManager = $this->createStub(MediaManager::class);
        $frontendHandler = $this->createMock(FrontendHandler::class);
        $translator = $this->createMock(Translator::class);
        $instanceConfig = $this->createMock(InstanceConfig::class);
        $siteConfig = $this->createMock(ConfigEntity::class);
        $configManager = $this->createMock(ConfigManager::class);

        $siteHandler->expects(self::exactly(2))
            ->method('getSiteConfig')
            ->willReturn($siteConfig);

        $siteConfig->expects(self::exactly(2))
            ->method('get')
            ->with('site_title')
            ->willReturn(null);

        $presenter->expects(self::exactly(3))
            ->method('getInstanceConfig')
            ->willReturn($instanceConfig);

        $instanceConfig->expects(self::exactly(3))
            ->method('getMenuItem')
            ->willReturn(null);

        $frontendHandler->expects(self::exactly(2))
            ->method('output')
            ->with('title')
            ->willReturn('Frontend title');

        $translator->expects(self::exactly(2))
            ->method('trans')
            ->willReturnArgument(0);

        $configManager->expects(self::once())
            ->method('get')
            ->with('seo')
            ->willReturn(null);

        $seoSetting = new SeoSetting(
            $configManager,
            $this->createStub(Storage::class),
            $this->createStub(FileRepository::class),
            $mediaManager,
            $this->createStub(Keygen::class),
        );

        $resolver = new PublicMetadataResolver(
            $siteHandler,
            $presenter,
            $seoSetting,
            $mediaManager,
            $frontendHandler,
            $translator,
        );

        $metadata = $resolver->toData(null);

        self::assertSame('Frontend title', $metadata->browserTitle);
        self::assertSame('Frontend title', $metadata->pageTitle);
        self::assertSame([], $metadata->images);
    }

    public function test_avoids_duplicate_public_titles(): void
    {
        $siteHandler = $this->createMock(SiteHandler::class);
        $presenter = $this->createMock(Presenter::class);
        $mediaManager = $this->createStub(MediaManager::class);
        $frontendHandler = $this->createMock(FrontendHandler::class);
        $translator = $this->createMock(Translator::class);
        $instanceConfig = $this->createMock(InstanceConfig::class);
        $siteConfig = $this->createMock(ConfigEntity::class);
        $configManager = $this->createMock(ConfigManager::class);

        $siteHandler->expects(self::exactly(2))
            ->method('getSiteConfig')
            ->willReturn($siteConfig);

        $siteConfig->expects(self::exactly(2))
            ->method('get')
            ->with('site_title')
            ->willReturn('XE3');

        $presenter->expects(self::exactly(3))
            ->method('getInstanceConfig')
            ->willReturn($instanceConfig);

        $instanceConfig->expects(self::exactly(3))
            ->method('getMenuItem')
            ->willReturn(null);

        $frontendHandler->expects(self::exactly(2))
            ->method('output')
            ->with('title')
            ->willReturn('XE3');

        $translator->expects(self::exactly(4))
            ->method('trans')
            ->with('XE3')
            ->willReturn('XE3');

        $configManager->expects(self::once())
            ->method('get')
            ->with('seo')
            ->willReturn(null);

        $seoSetting = new SeoSetting(
            $configManager,
            $this->createStub(Storage::class),
            $this->createStub(FileRepository::class),
            $mediaManager,
            $this->createStub(Keygen::class),
        );

        $resolver = new PublicMetadataResolver(
            $siteHandler,
            $presenter,
            $seoSetting,
            $mediaManager,
            $frontendHandler,
            $translator,
        );

        $metadata = $resolver->toData(null);

        self::assertSame('XE3', $metadata->browserTitle);
        self::assertSame('XE3', $metadata->pageTitle);
    }

    public function test_keeps_legacy_browser_titles_separate(): void
    {
        $previous = Container::getInstance();
        $app = new Container();
        $app->instance('config', new Repository([
            'xe' => [
                'php85_preserve_legacy_titles' => true,
            ],
        ]));

        Container::setInstance($app);

        try {
            $siteHandler = $this->createStub(SiteHandler::class);
            $siteHandler->method('getSiteConfig')
                ->willReturn(new ConfigEntity());

            $presenter = $this->createStub(Presenter::class);
            $instance = $this->createStub(InstanceConfig::class);
            $instance->method('getMenuItem')->willReturn(null);
            $presenter->method('getInstanceConfig')->willReturn($instance);

            $frontend = $this->createStub(FrontendHandler::class);
            $frontend->method('output')->willReturn('Page');

            $translator = $this->createStub(Translator::class);
            $translator->method('trans')->willReturnCallback(
                static fn (string $key): string => [
                    'site' => 'XE',
                    'subtitle' => 'Community',
                ][$key] ?? $key,
            );

            $media = $this->createStub(MediaManager::class);
            $config = $this->createStub(ConfigManager::class);
            $config->method('get')->willReturn(new ConfigEntity([
                'vars' => '{"mainTitle":"site","subTitle":"subtitle"}',
            ]));

            $setting = new SeoSetting(
                $config,
                $this->createStub(Storage::class),
                $this->createStub(FileRepository::class),
                $media,
                $this->createStub(Keygen::class),
            );

            $resolver = new PublicMetadataResolver(
                $siteHandler,
                $presenter,
                $setting,
                $media,
                $frontend,
                $translator,
            );

            $metadata = $resolver->toData(null);

            self::assertSame('XE - Community', $metadata->browserTitle);
            self::assertSame('Page', $metadata->pageTitle);

            $article = $this->createStub(SeoUsable::class);
            $article->method('getTitle')->willReturn('News &amp; events');
            $article->method('getImages')->willReturn([]);

            self::assertSame('News & events | XE', $resolver->toData($article)->browserTitle);
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_appends_menu_title_to_seo_title(): void
    {
        $siteHandler = $this->createStub(SiteHandler::class);
        $presenter = $this->createStub(Presenter::class);
        $mediaManager = $this->createStub(MediaManager::class);
        $frontendHandler = $this->createStub(FrontendHandler::class);
        $translator = $this->createStub(Translator::class);
        $instanceConfig = $this->createStub(InstanceConfig::class);
        $siteConfig = $this->createStub(ConfigEntity::class);
        $configManager = $this->createStub(ConfigManager::class);
        $seoUsable = $this->createStub(SeoUsable::class);
        $menuItem = $this->createStub(MenuItem::class);

        $siteConfig->method('get')
            ->willReturnMap([
                [
                    'site_title',
                    null,
                    'XE3',
                ],
            ]);

        $siteHandler->method('getSiteConfig')->willReturn($siteConfig);

        $translator->method('trans')->willReturnArgument(0);

        $presenter->method('getInstanceConfig')
            ->willReturn($instanceConfig);

        $instanceConfig->method('getMenuItem')->willReturn($menuItem);

        $menuItem->method('__get')->willReturnCallback(
            static fn (string $key): ?string => $key === 'title' ? '포럼' : null,
        );

        $seoUsable->method('getTitle')->willReturn('게시물 &amp; 제목');
        $seoUsable->method('getImages')->willReturn([]);

        $configManager->method('get')->willReturn(null);

        $seoSetting = new SeoSetting(
            $configManager,
            $this->createStub(Storage::class),
            $this->createStub(FileRepository::class),
            $mediaManager,
            $this->createStub(Keygen::class),
        );

        $resolver = new PublicMetadataResolver(
            $siteHandler,
            $presenter,
            $seoSetting,
            $mediaManager,
            $frontendHandler,
            $translator,
        );

        $metadata = $resolver->toData($seoUsable);

        self::assertSame('게시물 & 제목 - 포럼 | XE3', $metadata->browserTitle);
        self::assertSame('게시물 & 제목', $metadata->pageTitle);
    }
}
