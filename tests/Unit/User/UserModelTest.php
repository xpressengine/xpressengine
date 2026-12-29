<?php

/**
 * Class UserModelTest
 *
 * @category    Unit
 * @package     Tests\Unit\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\User;

use Carbon\CarbonInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Foundation\Application;
use Xpressengine\User\Models\User;

/**
 * Class UserModelTest
 *
 * @category    Unit
 * @package     Tests\Unit\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserModelTest extends TestCase
{
    public function test_casts_date_attributes_to_carbon(): void
    {
        $user = $this->newUserWithoutDynamicFill();

        $user->setRawAttributes(
            [
                'password_updated_at' => '2026-05-17 12:34:56',
                'login_at' => '2026-05-17 13:45:01',
            ],
            true,
        );

        self::assertInstanceOf(CarbonInterface::class, $user->password_updated_at);
        self::assertSame(
            '2026-05-17 12:34:56',
            $user->password_updated_at->format('Y-m-d H:i:s'),
        );
        self::assertInstanceOf(CarbonInterface::class, $user->login_at);
        self::assertSame('2026-05-17 13:45:01', $user->login_at->format('Y-m-d H:i:s'));
    }

    public function test_legacy_zero_login_date_becomes_null(): void
    {
        $user = $this->newUserWithoutDynamicFill();

        $user->setRawAttributes(
            [
                'login_at' => '0000-00-00 00:00:00',
            ],
            true,
        );

        self::assertNull($user->login_at);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $app = new Application(dirname(__DIR__, 3));
        $app->instance(DynamicFieldHandler::class, new class
        {
            public function getDynamicAttributes(): array
            {
                return [];
            }
        });
    }

    private function newUserWithoutDynamicFill(): User
    {
        $reflection = new ReflectionClass(User::class);
        $user = $reflection->newInstanceWithoutConstructor();
        $reflection->getMethod('initializeHasAttributes')->invoke($user);

        $user->setDateFormat('Y-m-d H:i:s');

        return $user;
    }
}
