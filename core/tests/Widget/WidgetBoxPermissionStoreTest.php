<?php

/**
 * Class WidgetBoxPermissionStoreTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Widget;

use Closure;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Factories\WidgetBoxGrantFactory;
use Xpressengine\Widget\Stores\WidgetBoxPermissionStore;

/**
 * Class WidgetBoxPermissionStoreTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxPermissionStoreTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_default_edit_grants_super_edit(): void
    {
        $calls = [];
        $permissionHandler = new WidgetBoxPermissionHandlerDouble(
            registerCallback: static function (
                string $name,
                Grant $grant,
                ?string $siteKey = null,
            ) use (&$calls): void {
                $calls[] = [$name, $grant];
            },
        );

        $store = $this->makeStore($permissionHandler);
        $store->registerDefaultEditPermission('main', 'default');

        self::assertCount(1, $calls);
        self::assertSame('widgetbox.main', $calls[0][0]);
        self::assertSame(Rating::SUPER, $calls[0][1]->get('edit')[Grant::RATING_TYPE]);
    }

    public function test_edit_permission_removal_uses_widget_box_name(): void
    {
        $calls = [];
        $permissionHandler = new WidgetBoxPermissionHandlerDouble(
            destroyCallback: static function (string $name, ?string $siteKey = null) use (&$calls): void {
                $calls[] = $name;
            },
        );

        $store = $this->makeStore($permissionHandler);
        $store->destroyEditPermission('main', 'default');

        self::assertSame(['widgetbox.main'], $calls);
    }

    public function test_registration_normalizes_box_id(): void
    {
        $calls = [];
        $permissionHandler = new WidgetBoxPermissionHandlerDouble(
            registerCallback: static function (
                string $name,
                Grant $grant,
                ?string $siteKey = null,
            ) use (&$calls): void {
                $calls[] = $name;
            },
        );

        $store = $this->makeStore($permissionHandler);
        $store->registerDefaultEditPermission('/main//section/', 'default');

        self::assertSame(['widgetbox.main.section'], $calls);
    }

    public function test_lookup_uses_normalized_permission_name(): void
    {
        $permission = new Permission();
        $calls = [];
        $permissionHandler = new WidgetBoxPermissionHandlerDouble(
            getCallback: static function (string $name, ?string $siteKey) use (
                &$calls,
                $permission
            ): ?Permission {
                $calls[] = [$name, $siteKey];

                return $permission;
            },
        );

        $store = $this->makeStore($permissionHandler);

        self::assertSame(
            $permission,
            $store->findPermission('/main//section/', 'default'),
        );

        self::assertSame(
            [
                [
                    'widgetbox.main.section',
                    'default',
                ],
            ],
            $calls,
        );
    }

    private function makeStore(PermissionHandler $permissionHandler): WidgetBoxPermissionStore
    {
        return new WidgetBoxPermissionStore(
            $permissionHandler,
            new WidgetBoxGrantFactory(),
        );
    }
}

/**
 * Class WidgetBoxPermissionHandlerDouble
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetBoxPermissionHandlerDouble extends PermissionHandler
{
    public function __construct(
        private ?Closure $getCallback = null,
        private ?Closure $registerCallback = null,
        private ?Closure $destroyCallback = null,
    ) {
        parent::__construct(Mockery::mock(PermissionRepository::class));
    }

    public function get(string $name, ?string $siteKey = null): ?Permission
    {
        return ($this->getCallback ?? static function (string $name, ?string $siteKey = null): ?Permission {
            return null;
        })($name, $siteKey);
    }

    public function register(string $name, Grant $grant, ?string $siteKey = null): Permission
    {
        ($this->registerCallback ?? static function (string $name, Grant $grant, ?string $siteKey = null): void {
        })($name, $grant, $siteKey);

        return new Permission();
    }

    public function destroy(string $name, ?string $siteKey = null): void
    {
        ($this->destroyCallback ?? static function (string $name, ?string $siteKey = null): void {
        })($name, $siteKey);
    }
}
