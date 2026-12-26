<?php

/**
 * Class PermissionSupportTest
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
use Xpressengine\Permission\PermissionSupport;

/**
 * Class PermissionSupportTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionSupportTest extends TestCase
{
    public function test_parses_ability_prefixed_grant_inputs(): void
    {
        $support = new PermissionSupportTestStub;

        $grantData = $support->makeGrantDataForTest(
            [
                'accessMode' => 'manual',
                'accessRating' => 'guest',
                'accessGroup' => 'group-a,group-b',
                'accessUser' => 'user-a',
                'accessExcept' => 'user-b',
                'accessExceptGroup' => 'group-c',
                'accessVGroup' => [
                    'virtual-a',
                ],
            ],
            'access',
        );

        self::assertSame(
            [
                Grant::RATING_TYPE => 'guest',
                Grant::GROUP_TYPE => [
                    'group-a',
                    'group-b',
                ],
                Grant::USER_TYPE => [
                    'user-a',
                ],
                Grant::EXCEPT_TYPE => [
                    'user-b',
                ],
                Grant::EXCEPT_GROUP_TYPE => [
                    'group-c',
                ],
                Grant::VGROUP_TYPE => [
                    'virtual-a',
                ],
            ],
            $grantData,
        );
    }

    public function test_inherited_ability_yields_null_grant_data(): void
    {
        $support = new PermissionSupportTestStub;

        self::assertNull($support->makeGrantDataForTest(
            [
                'accessMode' => 'inherit',
                'accessRating' => 'guest',
            ],
            'access',
        ));
    }
}

/**
 * Class PermissionSupportTestStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionSupportTestStub
{
    use PermissionSupport;

    /**
     * @param array<string, mixed> $inputs
     *
     * @return array<string, mixed>|null
     */
    public function makeGrantDataForTest(array $inputs, string $ability): ?array
    {
        return $this->makeGrantData($inputs, $ability);
    }
}
