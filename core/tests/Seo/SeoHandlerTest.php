<?php

/**
 * Class SeoHandlerTest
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

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;
use Xpressengine\Seo\Renderers\Contracts\Renderer;
use Xpressengine\Seo\Resolvers\Contracts\MetadataResolver;
use Xpressengine\Seo\SeoHandler;
use Xpressengine\Seo\SeoMetadata;
use Xpressengine\Seo\SeoRendererExecutor;
use Xpressengine\Seo\SeoSetting;
use Xpressengine\Seo\SeoUsable;

/**
 * Class SeoHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SeoHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private SeoSetting $seoSetting;

    public function test_import_passes_metadata_to_executor(): void
    {
        /** @var SeoUsable&MockInterface $seoUsable */
        $seoUsable = m::mock(SeoUsable::class);
        /** @var MetadataResolver&MockInterface $metadataResolver */
        $metadataResolver = m::mock(MetadataResolver::class);
        /** @var Renderer&MockInterface $renderer */
        $renderer = m::mock(Renderer::class);
        $seoMetadata = new SeoMetadata(browserTitle: 'SEO title');

        $metadataResolver->shouldReceive('toData')
            ->once()
            ->with($seoUsable)
            ->andReturn($seoMetadata);

        $renderer->shouldReceive('exec')
            ->once()
            ->with($seoMetadata);

        $seoRendererExecutor = new SeoRendererExecutor();
        $seoRendererExecutor->add($renderer);

        $handler = new SeoHandler(
            $metadataResolver,
            $seoRendererExecutor,
            $this->seoSetting,
        );

        $handler->import([$seoUsable, new stdClass()]);

        $this->addToAssertionCount(1);
    }

    public function test_frozen_import_only_emits_noindex(): void
    {
        /** @var MetadataResolver&MockInterface $metadataResolver */
        $metadataResolver = m::mock(MetadataResolver::class);
        /** @var Renderer&MockInterface $renderer */
        $renderer = m::mock(Renderer::class);
        $renderer->shouldReceive('exec')
            ->once()
            ->with(m::on(
                static fn (SeoMetadata $metadata): bool => $metadata->robots === 'noindex',
            ));

        $seoRendererExecutor = new SeoRendererExecutor();
        $seoRendererExecutor->add($renderer);

        $handler = new SeoHandler(
            $metadataResolver,
            $seoRendererExecutor,
            $this->seoSetting,
        );

        $handler->notExec();
        $handler->import(m::mock(SeoUsable::class));

        $this->addToAssertionCount(1);
    }

    public function test_add_renderer_delegates_to_executor(): void
    {
        /** @var Renderer&MockInterface $renderer */
        $renderer = m::mock(Renderer::class);
        /** @var MetadataResolver&MockInterface $metadataResolver */
        $metadataResolver = m::mock(MetadataResolver::class);
        $seoRendererExecutor = new SeoRendererExecutor();
        $seoMetadata = new SeoMetadata(browserTitle: 'SEO title');

        $handler = new SeoHandler(
            $metadataResolver,
            $seoRendererExecutor,
            $this->seoSetting,
        );

        $handler->addRenderer($renderer);

        $renderer->shouldReceive('exec')
            ->once()
            ->with($seoMetadata);

        $metadataResolver->shouldReceive('toData')
            ->once()
            ->andReturn($seoMetadata);

        $handler->import(m::mock(SeoUsable::class));

        $this->addToAssertionCount(1);
    }

    public function test_extracts_first_seo_usable_item(): void
    {
        /** @var MetadataResolver&MockInterface $metadataResolver */
        $metadataResolver = m::mock(MetadataResolver::class);
        /** @var SeoUsable&MockInterface $seoUsable */
        $seoUsable = m::mock(SeoUsable::class);

        $handler = new SeoHandler(
            $metadataResolver,
            new SeoRendererExecutor(),
            $this->seoSetting,
        );

        self::assertSame(
            $seoUsable,
            $handler->extractSeoUsable([
                new stdClass(),
                $seoUsable,
                new stdClass(),
            ]),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seoSetting = (new ReflectionClass(SeoSetting::class))->newInstanceWithoutConstructor();
    }
}
