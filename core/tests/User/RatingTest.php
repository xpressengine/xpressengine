<?php

/**
 * Class RatingTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\User;

use PHPUnit\Framework\TestCase;
use Xpressengine\User\Exceptions\UnknownCriterionException;
use Xpressengine\User\Rating;

/**
 * Class RatingTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RatingTest extends TestCase
{
    public function test_compare(): void
    {
        $this->assertEquals(-1, Rating::compare(Rating::GUEST, Rating::USER));
        $this->assertEquals(1, Rating::compare(Rating::USER, Rating::GUEST));
        $this->assertEquals(0, Rating::compare(Rating::USER, Rating::USER));
    }

    public function test_compare_rejects_unknown_rating(): void
    {
        $this->expectException(UnknownCriterionException::class);

        Rating::compare(Rating::USER, 'foo');
    }
}
