<?php

/**
 * Class ModuleHandlerTest
 *
 * @category    Test
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Menu;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;
use Xpressengine\Menu\Exceptions\NotFoundModuleException;
use Xpressengine\Menu\ModuleHandler;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class ModuleHandlerTest
 *
 * @category    Test
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ModuleHandlerTest extends TestCase
{
    /** @var PluginRegister&MockObject */
    private MockObject $register;

    /**
     * 등록된 메뉴 모듈 클래스 목록을 그대로 반환한다.
     */
    public function test_lists_registered_modules(): void
    {
        $moduleClasses = [stdClass::class];

        $this->register->expects($this->once())
            ->method('get')
            ->with('module')
            ->willReturn($moduleClasses);

        self::assertSame($moduleClasses, (new ModuleHandler($this->register))->getAll());
    }

    /**
     * 등록된 각 모듈 클래스에서 이름·설명·스크린샷 정보를 구성한다.
     */
    public function test_lists_module_metadata(): void
    {
        $this->register->expects($this->once())
            ->method('get')
            ->with('module')
            ->willReturn([ModuleHandlerTestModuleInfo::class]);

        self::assertSame(
            [
                [
                    'id' => 'id',
                    'title' => 'title',
                    'description' => 'description',
                    'screenshot' => 'screenshot',
                ],
            ],
            (new ModuleHandler($this->register))->getAllModuleInfo(),
        );
    }

    /**
     * 모듈 ID에 등록된 클래스명을 반환한다.
     */
    public function test_returns_registered_module_class(): void
    {
        $moduleClass = stdClass::class;

        $this->register->expects($this->once())
            ->method('get')
            ->with('module/xpressengine@test')
            ->willReturn($moduleClass);

        self::assertSame(
            $moduleClass,
            (new ModuleHandler($this->register))->getModuleClassName('module/xpressengine@test'),
        );
    }

    /**
     * 등록된 클래스의 메뉴 모듈 객체를 생성한다.
     */
    public function test_creates_registered_module(): void
    {
        $this->register->expects($this->once())
            ->method('get')
            ->with('module/xpressengine@test')
            ->willReturn(stdClass::class);

        self::assertInstanceOf(
            stdClass::class,
            (new ModuleHandler($this->register))->getModuleObject('module/xpressengine@test'),
        );
    }

    /**
     * 모듈 생성 시 생성자 의존성을 컨테이너에서 주입한다.
     */
    public function test_injects_module_dependencies(): void
    {
        $this->register->expects($this->once())
            ->method('get')
            ->with('module/xpressengine@test')
            ->willReturn(ModuleHandlerTestModule::class);

        $module = (new ModuleHandler($this->register))->getModuleObject('module/xpressengine@test');

        self::assertInstanceOf(ModuleHandlerTestModule::class, $module);
        self::assertInstanceOf(stdClass::class, $module->dependency);
    }

    /**
     * 등록되지 않은 모듈 ID 요청은 예외를 발생시킨다.
     */
    public function test_rejects_unknown_module(): void
    {
        $this->register->expects($this->once())
            ->method('get')
            ->with('module/xpressengine@test')
            ->willReturn(null);

        $this->expectException(NotFoundModuleException::class);

        (new ModuleHandler($this->register))->getModuleObject('module/xpressengine@test');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->register = $this->createMock(PluginRegister::class);
    }
}

/**
 * Class ModuleHandlerTestModule
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ModuleHandlerTestModule
{
    public stdClass $dependency;

    public function __construct(stdClass $dependency)
    {
        $this->dependency = $dependency;
    }
}

/**
 * Class ModuleHandlerTestModuleInfo
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ModuleHandlerTestModuleInfo
{
    public static function getId(): string
    {
        return 'id';
    }

    public static function getComponentInfo(string $name): string
    {
        return [
            'name' => 'title',
            'description' => 'description',
            'screenshot' => 'screenshot',
        ][$name];
    }
}
