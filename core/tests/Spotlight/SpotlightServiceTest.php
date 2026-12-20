<?php

/**
 * Class SpotlightServiceTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Spotlight;

use PHPUnit\Framework\TestCase;
use Xpressengine\Spotlight\Exceptions\SpotlightNotFoundException;
use Xpressengine\Spotlight\Services\SpotlightService;
use Xpressengine\Spotlight\SpotlightContainer;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class SpotlightServiceTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class SpotlightServiceTest extends TestCase
{
    public function testContainerSuppliesSearchAndDetails(): void
    {
        $container = new SpotlightContainer;
        $container->add(new SpotlightEntity('first', 'First item', null, '/first'));
        $container->add(new SpotlightEntity(
            'custom',
            'Custom title',
            'Description',
            '/custom'
        ));
        $service = new SpotlightService($container);

        self::assertSame('custom', $service->search('CUSTOM')->first()->getId());
        self::assertSame('/custom', $service->getOrFail('custom')->getLink());
        self::assertSame('first', $service->search(null, '/first')->first()->getId());
    }

    public function testMissingItemIsNotReadFromAnotherContainer(): void
    {
        $service = new SpotlightService(new SpotlightContainer);

        $this->expectException(SpotlightNotFoundException::class);

        $service->getOrFail('missing');
    }
}
