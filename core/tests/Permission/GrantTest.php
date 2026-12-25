<?php

/**
 * Class GrantTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Permission;

use PHPUnit\Framework\TestCase;
use Xpressengine\Permission\Grant;

/**
 * Class GrantTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GrantTest extends TestCase
{
    public function test_legacy_set_preserves_empty_options(): void
    {
        $grant = new Grant();

        $grant->set('access', Grant::GROUP_TYPE, []);

        self::assertSame([
            Grant::GROUP_TYPE => [],
        ], $grant->get('access'));
    }

    public function test_set_with_two_arguments_still_sets_whole_action_value(): void
    {
        $grant = new Grant();

        $grant->set('access', Grant::RATING_TYPE);

        self::assertSame(Grant::RATING_TYPE, $grant->get('access'));
    }

    public function test_except_with_one_argument_uses_fluent_key_exclusion(): void
    {
        $grant = new Grant([
            'access' => Grant::RATING_TYPE,
            'edit' => Grant::GROUP_TYPE,
        ]);

        self::assertSame([
            'access' => Grant::RATING_TYPE,
        ], $grant->except('edit'));
    }

    public function test_except_with_two_arguments_adds_legacy_except_payload(): void
    {
        $grant = new Grant();

        $result = $grant->except('edit', [1]);

        self::assertSame($grant, $result);
        self::assertSame([
            Grant::EXCEPT_TYPE => [1],
        ], $grant->get('edit'));
    }
}
