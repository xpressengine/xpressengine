<?php

/**
 * Class WidgetBoxPolicyTest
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
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Factories\WidgetBoxGrantFactory;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Providers\WidgetServiceProvider;
use Xpressengine\Widget\Stores\WidgetBoxPermissionStore;

/**
 * Class WidgetBoxPolicyTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxPolicyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_update_checks_widget_box_permission(): void
    {
        $calls = [];
        $permissionHandler = new WidgetBoxPolicyPermissionHandlerDouble(
            getCallback: static function (string $name, ?string $siteKey) use (&$calls): ?Permission {
                $calls[] = [$name, $siteKey];

                return new Permission([
                    'grants' => json_encode([
                        'edit' => [
                            Grant::RATING_TYPE => Rating::SUPER,
                            Grant::GROUP_TYPE => [],
                            Grant::USER_TYPE => [],
                            Grant::EXCEPT_TYPE => [],
                        ],
                    ]),
                ]);
            },
        );

        $policy = new WidgetBoxPolicy(
            $this->makeStore($permissionHandler),
        );

        self::assertTrue(
            $policy->update(
                $this->makeUser(Rating::SUPER),
                $this->makeWidgetBox('main', 'default'),
            ),
        );

        self::assertSame(
            [
                [
                    'widgetbox.main',
                    'default',
                ],
            ],
            $calls,
        );
    }

    public function test_update_requires_permission(): void
    {
        $permissionHandler = new WidgetBoxPolicyPermissionHandlerDouble();
        $policy = new WidgetBoxPolicy(
            $this->makeStore($permissionHandler),
        );

        self::assertFalse(
            $policy->update(
                $this->makeUser(Rating::SUPER),
                $this->makeWidgetBox('main', 'other-site'),
            ),
        );
    }

    public function test_widget_provider_registers_policy(): void
    {
        /** @var GateContract&MockInterface $gate */
        $gate = Mockery::mock(GateContract::class);
        $gate
            ->shouldReceive('policy')
            ->once()
            ->with(WidgetBox::class, WidgetBoxPolicy::class);

        (new WidgetServiceProvider(new Container()))->boot($gate);

        self::addToAssertionCount(1);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container();
        /** @var GateContract&MockInterface $gate */
        $gate = Mockery::mock(GateContract::class);
        $gate->shouldReceive('forUser')->andReturnSelf();
        $gate->shouldReceive('allows')->andReturn(true);
        $container->instance(GateContract::class, $gate);

        $site = Mockery::mock();
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $container->instance(\Xpressengine\Site\SiteHandler::class, $site);

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }

    private function makeWidgetBox(string $id, string $siteKey): WidgetBox
    {
        $widgetBox = new WidgetBox();
        $widgetBox->setAttribute(WidgetBoxField::ID, $id);
        $widgetBox->setAttribute(WidgetBoxField::SITE_KEY, $siteKey);

        return $widgetBox;
    }

    private function makeStore(PermissionHandler $permissionHandler): WidgetBoxPermissionStore
    {
        return new WidgetBoxPermissionStore(
            $permissionHandler,
            new WidgetBoxGrantFactory(),
        );
    }

    /**
     * @return UserInterface&MockInterface
     */
    private function makeUser(string $rating): UserInterface
    {
        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn($rating);

        return $user;
    }
}

/**
 * Class WidgetBoxPolicyPermissionHandlerDouble
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetBoxPolicyPermissionHandlerDouble extends PermissionHandler
{
    public function __construct(
        private ?Closure $getCallback = null,
    ) {
        parent::__construct(Mockery::mock(PermissionRepository::class));
    }

    public function get(string $name, ?string $siteKey = null): ?Permission
    {
        return ($this->getCallback ?? static function (string $name, ?string $siteKey = null): ?Permission {
            return null;
        })($name, $siteKey);
    }
}
