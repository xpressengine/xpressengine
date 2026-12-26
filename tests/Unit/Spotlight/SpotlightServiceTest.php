<?php

/**
 * Class SpotlightServiceTest
 *
 * @category    Unit
 * @package     Tests\Unit\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Spotlight;

use PHPUnit\Framework\TestCase;
use Xpressengine\Spotlight\Exceptions\SpotlightNotFoundException;
use Xpressengine\Spotlight\Importers\ArrayImporter;
use Xpressengine\Spotlight\Services\SpotlightService;
use Xpressengine\Spotlight\SpotlightContainer;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class SpotlightServiceTest
 *
 * @category    Unit
 * @package     Tests\Unit\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightServiceTest extends TestCase
{
    private SpotlightService $spotlightService;

    public function test_search_applies_keyword_and_link_filters(): void
    {
        $results = $this->spotlightService->search('analytics', '/analytics');

        $this->assertCount(1, $results);
        $this->assertSame('dashboard.analytics', $results->first()?->getId());
    }

    public function test_get_or_fail_returns_entity_by_id(): void
    {
        $entity = $this->spotlightService->getOrFail('settings.general');

        $this->assertInstanceOf(SpotlightEntity::class, $entity);
        $this->assertSame('/settings/general', $entity->getLink());
    }

    public function test_get_or_fail_throws_for_missing_entity(): void
    {
        $this->expectException(SpotlightNotFoundException::class);

        $this->spotlightService->getOrFail('missing');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new SpotlightContainer();
        $container->addImporter('array', new ArrayImporter());

        $container->add(
            [
                'id' => 'settings.general',
                'title' => 'General Settings',
                'description' => 'Core configuration',
                'link' => '/settings/general',
            ],
            'array',
        );

        $container->add(
            [
                'id' => 'dashboard.analytics',
                'title' => 'Analytics',
                'description' => 'Traffic Dashboard',
                'link' => '/analytics',
            ],
            'array',
        );

        $this->spotlightService = new SpotlightService($container);
    }
}
