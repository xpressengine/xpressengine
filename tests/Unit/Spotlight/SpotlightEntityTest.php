<?php

/**
 * Class SpotlightEntityTest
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
use Xpressengine\Spotlight\Exceptions\SpotlightEntityException;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class SpotlightEntityTest
 *
 * @category    Unit
 * @package     Tests\Unit\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightEntityTest extends TestCase
{
    public function test_make_builds_typed_item_from_array(): void
    {
        $item = SpotlightEntity::make([
            'id' => 123,
            'title' => 'Dashboard',
            'description' => null,
            'link' => '/dashboard',
        ]);

        $this->assertSame('123', $item->getId());
        $this->assertSame('Dashboard', $item->getTitle());
        $this->assertNull($item->getDescription());
        $this->assertSame('/dashboard', $item->getLink());
    }

    public function test_make_requires_id_title_and_link(): void
    {
        $this->expectException(SpotlightEntityException::class);
        $this->expectExceptionMessage('Required value title does not exist.');

        SpotlightEntity::make([
            'id' => 'settings',
            'link' => '/settings',
        ]);
    }
}
