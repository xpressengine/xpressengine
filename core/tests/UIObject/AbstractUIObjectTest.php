<?php

/**
 * Class AbstractUIObjectTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\UIObject;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Facades\Facade;
use RuntimeException;
use Xpressengine\AppConfig\Providers\AppConfigBindServiceProvider;
use Xpressengine\UIObject\AbstractUIObject;

final class AbstractUIObjectTest extends \PHPUnit\Framework\TestCase
{
    public function testSeqIncrementsPerUiObject(): void
    {
        TestUIObject::$sequence = 0;

        $this->assertSame(1, TestUIObject::seq());
        $this->assertSame(2, TestUIObject::seq());
        $this->assertSame(3, TestUIObject::seq());
    }

    public function testRenderReturnsTemplateHtml(): void
    {
        $uio = new TestUIObject([]);

        $this->assertSame('<div>template</div>', (string) $uio->render());
    }

    public function testToStringDoesNotExposeRenderExceptionMessage(): void
    {
        $uio = new FailingUIObject([]);

        $this->assertSame('', (string) $uio);
    }

    public function testToStringThrowsRenderExceptionInDebugMode(): void
    {
        $container = new Container;
        $container->instance(
            ConfigRepository::class,
            new Repository([
                'app' => [
                    'debug' => true,
                ],
            ]),
        );

        (new AppConfigBindServiceProvider($container))->register();

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        $user = $this->createStub(\Xpressengine\User\UserInterface::class);
        $user->method('getRating')
            ->willReturn(\Xpressengine\User\Rating::SUPER);

        $guard = $this->createStub(\Illuminate\Contracts\Auth\Guard::class);
        $guard->method('user')->willReturn($user);
        $container->instance(\Illuminate\Contracts\Auth\Guard::class, $guard);

        $uio = new FailingUIObject([]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('secret render failure');

        (string) $uio;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }
}

class TestUIObject extends AbstractUIObject
{
    protected string $template = '<div>template</div>';
}

class FailingUIObject extends AbstractUIObject
{
    public function render()
    {
        throw new RuntimeException('secret render failure');
    }
}
