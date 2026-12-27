<?php

/**
 * Class EntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Support;

use ArrayIterator;
use PHPUnit\Framework\TestCase;
use Xpressengine\Support\Entity;

/**
 * Class EntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EntityTest extends TestCase
{
    public function test_only_fill_applies_the_allowlist(): void
    {
        $entity = new class([
            'id' => 7,
            'title' => 'Old',
        ]) extends Entity
        {
            protected $fillable = ['title'];

            protected $hidden = ['id'];
        };

        $this->assertSame($entity, $entity->fill(new ArrayIterator([
            'id' => 8,
            'title' => 'New',
            'extra' => 1,
        ])));

        $this->assertSame(
            [
                'id' => 7,
                'title' => 'Old',
            ],
            $entity->getOriginal(),
        );

        $this->assertSame(['title' => 'New'], $entity->getDirty());

        $this->assertSame(
            [
                'id' => 7,
                'title' => 'New',
            ],
            $entity->all(),
        );

        $this->assertSame(
            [
                'title' => 'New',
                'extra' => null,
            ],
            $entity->all('title', 'extra'),
        );

        $this->assertSame(['title' => 'New'], $entity->jsonSerialize());
    }
}
