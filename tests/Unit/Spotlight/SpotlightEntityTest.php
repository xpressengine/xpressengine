<?php

/**
 * Class SpotlightEntityTest
 *
 * @category    Unit
 * @package     Tests\Unit\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class SpotlightEntityTest extends TestCase
{
    public function testMakeBuildsTypedItemFromArray(): void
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

    public function testMakeRequiresIdTitleAndLink(): void
    {
        $this->expectException(SpotlightEntityException::class);
        $this->expectExceptionMessage('Required value title does not exist.');

        SpotlightEntity::make([
            'id' => 'settings',
            'link' => '/settings',
        ]);
    }
}
