<?php

/**
 * Class SeoRendererExecutorTest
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
use Xpressengine\Seo\Renderers\Contracts\Renderer;
use Xpressengine\Seo\SeoMetadata;
use Xpressengine\Seo\SeoRendererExecutor;

/**
 * Class SeoRendererExecutorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SeoRendererExecutorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_execute_runs_all_registered_renderers(): void
    {
        /** @var Renderer&MockInterface $firstRenderer */
        $firstRenderer = m::mock(Renderer::class);
        /** @var Renderer&MockInterface $secondRenderer */
        $secondRenderer = m::mock(Renderer::class);
        $seoMetadata = new SeoMetadata(browserTitle: 'SEO title');

        $firstRenderer->shouldReceive('exec')
            ->once()
            ->with($seoMetadata);

        $secondRenderer->shouldReceive('exec')
            ->once()
            ->with($seoMetadata);

        $executor = new SeoRendererExecutor();
        $executor->add($firstRenderer);
        $executor->add($secondRenderer);

        $executor->execute($seoMetadata);

        $this->addToAssertionCount(1);
    }
}
