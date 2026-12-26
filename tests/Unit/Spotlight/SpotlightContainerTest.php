<?php

/**
 * Class SpotlightContainerTest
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
use Xpressengine\Spotlight\Importers\ArrayImporter;
use Xpressengine\Spotlight\SpotlightContainer;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class SpotlightContainerTest
 *
 * @category    Unit
 * @package     Tests\Unit\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightContainerTest extends TestCase
{
    private SpotlightContainer $container;

    /**
     * Ensure imported items are stored under their normalized spotlight ids.
     */
    public function test_add_stores_imported_item_by_id(): void
    {
        $this->container->add(
            [
                'id' => 'settings.general',
                'title' => 'General Settings',
                'description' => 'Core configuration',
                'link' => '/settings/general',
            ],
            'array',
        );

        $stored = $this->container->find('settings.general');

        $this->assertInstanceOf(SpotlightEntity::class, $stored);
        $this->assertSame('/settings/general', $stored->getLink());
    }

    /**
     * Ensure search matches titles and descriptions without case sensitivity.
     */
    public function test_title_and_description_search_ignores_case(): void
    {
        $this->container->add(
            [
                'id' => 'settings.general',
                'title' => 'General Settings',
                'description' => 'Core configuration',
                'link' => '/settings/general',
            ],
            'array',
        );

        $this->container->add(
            [
                'id' => 'dashboard.analytics',
                'title' => 'Analytics',
                'description' => 'Traffic Dashboard',
                'link' => '/analytics',
            ],
            'array',
        );

        $titleResults = $this->container->search('general');
        $descriptionResults = $this->container->search('dashboard');

        $this->assertCount(1, $titleResults);
        $this->assertSame('settings.general', $titleResults->first()?->getId());
        $this->assertCount(1, $descriptionResults);
        $this->assertSame('dashboard.analytics', $descriptionResults->first()?->getId());
    }

    /**
     * Ensure missing URLs do not resolve to an unrelated spotlight item.
     */
    public function test_missing_link_returns_null(): void
    {
        $this->assertNull($this->container->findFirstByLink('/missing'));
    }

    /**
     * Ensure unknown importer keys are skipped without interrupting spotlight aggregation.
     */
    public function test_add_skips_unknown_importer(): void
    {
        $this->container->add([], 'missing');

        $this->assertCount(0, $this->container->all());
    }

    /**
     * Prepare a container with the array importer registered.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new SpotlightContainer();
        $this->container->addImporter('array', new ArrayImporter());
    }
}
