<?php

/**
 * Class MenuItemRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Menu;

use Illuminate\Events\Dispatcher;
use Mockery;
use PHPUnit\Framework\TestCase;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Menu\Repositories\IdentifierGenerator;
use Xpressengine\Menu\Repositories\MenuItemRepository;

/**
 * Class MenuItemRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuItemRepositoryTest extends TestCase
{
    use \Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;

    public function test_external_links_cannot_match_local_routes(): void
    {
        $items = new class(
            Mockery::mock(IdentifierGenerator::class),
            new Dispatcher,
        ) extends MenuItemRepository
        {
            protected function fetchByUrlPath(string $urlPath, array $with = [])
            {
                return collect([
                    (new MenuItem)->forceFill([
                        'id' => 'external',
                        'url' => 'https://other.test/news',
                    ]),
                    (new MenuItem)->forceFill([
                        'id' => 'local',
                        'url' => '/news',
                    ]),
                ]);
            }
        };

        $this->assertSame(
            ['local'],
            array_values($items
                ->fetchByUrl('https://example.test/news')
                ->pluck('id')
                ->all()),
        );
    }
}
