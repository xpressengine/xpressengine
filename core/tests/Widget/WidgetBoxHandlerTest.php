<?php

/**
 * Class WidgetBoxHandlerTest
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

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\Register\Container;
use Xpressengine\Widget\Actions\WidgetBoxAction;
use Xpressengine\Widget\Factories\WidgetBoxGrantFactory;
use Xpressengine\Widget\Presenters\BootstrapPresenter;
use Xpressengine\Widget\Stores\WidgetBoxPermissionStore;
use Xpressengine\Widget\Stores\WidgetBoxPresenterStore;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class WidgetBoxHandlerTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_presenter_registration_uses_register_container(): void
    {
        /** @var Container&MockInterface $container */
        $container = Mockery::mock(Container::class);
        $container->shouldReceive('push')
            ->once()
            ->with('widget/presenter', BootstrapPresenter::class);
        $container->shouldReceive('get')
            ->twice()
            ->with('widget/presenter', [])
            ->andReturn(
                [],
                [BootstrapPresenter::class],
            );

        $handler = new WidgetBoxHandler(
            new WidgetBoxAction(
                new WidgetBoxPermissionStore(
                    new PermissionHandler(Mockery::mock(PermissionRepository::class)),
                    new WidgetBoxGrantFactory(),
                ),
            ),
            new WidgetBoxPresenterStore($container),
        );

        $handler->addPresenter(BootstrapPresenter::class);

        self::assertSame(
            [BootstrapPresenter::class],
            $handler->getPresenters(),
        );
    }
}
