<?php

/**
 * Class SkinHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Skin;

use Detection\MobileDetect;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Cookie\CookieJar;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use ReflectionObject;
use Xpressengine\Config\ConfigManager as ConfigStore;
use Xpressengine\Media\MediaManager;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Mobile\Stores\MobileModeCookieStore;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Skin\Actions\RenderSettingsSkinAction;
use Xpressengine\Skin\Actions\ResolveAssignedSkinAction;
use Xpressengine\Skin\Actions\SkinErrorResponseAction;
use Xpressengine\Skin\Actions\SkinSettingFileAction;
use Xpressengine\Skin\Actions\SkinSettingsAction;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinFactory;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Skin\Stores\DefaultSkinStore;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinConfigStore;
use Xpressengine\Skin\Stores\SkinErrorDisplayRatingStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Skin\Values\SkinTarget;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;

/**
 * Class SkinHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinHandlerTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var SkinHandler
     */
    protected $handler;

    public function test_get_skin()
    {
        $id = 'module/pluginA@board/skin/pluginA@blue';

        $this->assertEquals($id, $this->handler->get($id)->getId());
    }

    public function test_get_list()
    {
        $skins = $this->handler->getList('module/pluginA@board');

        $this->assertCount(2, $skins);

        $skin = array_shift($skins);

        $this->assertEquals('module/pluginA@board/skin/pluginA@blue', $skin->getId());
    }

    public function test_get_list_of_settings_skin()
    {
        $skins = $this->handler->getList('module/pluginA@board', true);

        $this->assertEmpty($skins);
    }

    public function test_get_list_supporting_mobile()
    {
        $target = 'module/pluginA@real';
        $skins = $this->handler->getListSupportingMobile($target, true);

        $this->assertCount(1, $skins);
        $this->assertEquals('module/pluginA@real/settingsSkin/test', reset($skins)->getId());
    }

    public function test_get_list_supporting_desktop()
    {
        $target = 'module/pluginA@real';
        $skins = $this->handler->getListSupportingDesktop($target, true);

        $this->assertCount(1, $skins);
        $this->assertEquals(
            SkinHandlerRealSettingsTestSkin::class,
            reset($skins)->getClass(),
        );
    }

    public function test_set_default_skin()
    {
        $skinId = 'module/a/skin/default';
        $this->handler->setDefaultSkin('module/a', $skinId);
        $defaultSkinStore = $this->getPropertyValue($this->handler, 'defaultSkinStore');

        $this->assertSame($skinId, $defaultSkinStore->getSkin('module/a'));
    }

    public function test_set_default_settings_skin()
    {
        $skinId = 'module/a/skin/default';
        $this->handler->setDefaultSettingsSkin('module/a', $skinId);
        $defaultSkinStore = $this->getPropertyValue($this->handler, 'defaultSkinStore');

        $this->assertSame($skinId, $defaultSkinStore->getSettingsSkin('module/a'));
    }

    public function test_get_assigned_skin_without_stored_data()
    {
        $key = 'module/pluginA@real';

        $store = $this->getStore(function ($configStore) use ($key): void {
            $configStore->shouldReceive('getPureVal')
                ->withArgs(["skins.selected.{$key}.desktop"])
                ->twice()
                ->andReturnNull();
            $configStore->shouldReceive('getPureVal')
                ->withArgs([
                    "skins.configs.{$key}.module/pluginA@real/skin/test",
                    [],
                ])
                ->once()
                ->andReturn(['config']);
        });

        $this->handler = $this->newHandler($store);

        $this->handler->setDefaultSkin($key, 'module/pluginA@real/skin/test');
        $skinObj = $this->handler->getAssignedSkinEntity($key, null);

        $this->assertInstanceOf('\Xpressengine\Skin\SkinEntity', $skinObj);
        $this->assertEquals(['config'], $skinObj->setting());
        $this->assertNull(SkinHandlerTestSkin::$defaultSkin);
    }

    public function test_get_assigned_skin_from_storage()
    {
        $key = 'module/pluginA@real';

        $store = $this->getStore(function ($configStore) use ($key): void {
            $configStore->shouldReceive('getPureVal')
                ->withArgs(["skins.selected.{$key}.desktop"])
                ->once()
                ->andReturn('module/pluginA@real/skin/test');
            $configStore->shouldReceive('getPureVal')
                ->withArgs([
                    "skins.configs.{$key}.module/pluginA@real/skin/test",
                    [],
                ])
                ->once()
                ->andReturn(['config']);
        });

        $this->handler = $this->newHandler($store);

        $this->handler->setDefaultSkin($key, 'module/pluginA@real/skin/test');
        $skinObj = $this->handler->getAssignedSkinEntity($key, null);

        $this->assertInstanceOf('\Xpressengine\Skin\SkinEntity', $skinObj);
        $this->assertEquals(['config'], $skinObj->setting());
    }

    public function test_get_assigned_supports_external_plugins()
    {
        $key = 'module/pluginA@real';

        $store = $this->getStore(function ($configStore) use ($key): void {
            $configStore->shouldReceive('getPureVal')
                ->withArgs(["skins.selected.{$key}.desktop"])
                ->once()
                ->andReturn('module/pluginA@real/skin/test');
            $configStore->shouldReceive('getPureVal')
                ->withArgs([
                    "skins.configs.{$key}.module/pluginA@real/skin/test",
                    [],
                ])
                ->once()
                ->andReturn(['config']);
        });

        $this->handler = $this->newHandler($store);

        $this->handler->setDefaultSkin($key, 'module/pluginA@real/skin/test');
        $skinObj = $this->handler->getAssigned($key, null);

        $this->assertInstanceOf('\Xpressengine\Skin\SkinEntity', $skinObj);
        $this->assertEquals(['config'], $skinObj->setting());
    }

    public function test_missing_instance_selection_uses_target()
    {
        $key = 'module/pluginA@real';
        $instanceKey = $key.SkinTarget::INSTANCE_DELIMITER.'notice';

        $store = $this->getStore(function ($configStore) use ($instanceKey, $key): void {
            $configStore->shouldReceive('getPureVal')
                ->withArgs(["skins.selected.{$instanceKey}.desktop"])
                ->once()
                ->andReturnNull();
            $configStore->shouldReceive('getPureVal')
                ->withArgs(["skins.selected.{$key}.desktop"])
                ->once()
                ->andReturn('module/pluginA@real/skin/test');
            $configStore->shouldReceive('getPureVal')
                ->withArgs([
                    "skins.configs.{$instanceKey}.module/pluginA@real/skin/test",
                    [],
                ])
                ->once()
                ->andReturn(['config']);
        });

        $this->handler = $this->newHandler($store);

        $this->handler->setDefaultSkin($key, 'module/pluginA@real/skin/default');

        $skinObj = $this->handler->getAssignedSkinEntity([$key, 'notice'], 'desktop');

        $this->assertSame('module/pluginA@real/skin/test', $skinObj->getId());
        $this->assertInstanceOf(AbstractSkin::class, SkinHandlerTestSkin::$defaultSkin);
    }

    public function test_get_assigned_skin_for_missing_skin()
    {
        $key = 'noskin';

        $store = $this->getStore(function ($configStore) use ($key): void {
            $configStore->shouldReceive('getPureVal')
                ->withArgs(["skins.selected.{$key}.desktop"])
                ->twice()
                ->andReturnNull();
        });

        $this->handler = $this->newHandler($store);

        $this->expectException(\Xpressengine\Skin\Exceptions\SkinNotFoundException::class);

        $this->handler->getAssignedSkinEntity($key, null);
    }

    public function test_get_assigned_settings()
    {
        $key = 'module/pluginA@real';

        $skinObj = $this->handler->getAssignedSettings($key);

        $this->assertInstanceOf('\Xpressengine\Skin\SkinEntity', $skinObj);
        $this->assertEmpty($skinObj->setting());
    }

    public function test_assign()
    {
        $key = 'module/pluginA@real';
        $instanceId = 'notice';
        $skin = new SkinEntity(new AssignableSkinHandlerTestSkin());

        $storeKey = $key.SkinTarget::INSTANCE_DELIMITER.$instanceId;
        $store = $this->getStore(function ($configStore) use ($storeKey): void {
            $configStore->shouldReceive('setVal')
                ->withArgs(["skins.selected.{$storeKey}.desktop", 'foo'])
                ->once()
                ->andReturnNull();
        });

        $this->handler = $this->newHandler($store);

        $this->handler->assign([$key, $instanceId], $skin);

        $this->addToAssertionCount(1);
    }

    public function test_merge_key()
    {
        $d = SkinTarget::INSTANCE_DELIMITER;

        $this->assertEquals("a{$d}b", $this->handler->mergeKey('a', 'b'));
        $this->assertEquals('a', $this->handler->mergeKey('a'));
        $this->assertEquals("a{$d}b", $this->handler->mergeKey(['a', 'b']));
        $this->assertEquals("a{$d}b{$d}c", $this->handler->mergeKey(['a', 'b'], 'c'));
        $this->assertEquals("a{$d}c", $this->handler->mergeKey(['a', null], 'c'));
    }

    protected function tearDown(): void
    {
        SkinHandlerTestSkin::$defaultSkin = null;

        parent::tearDown();
    }

    protected function setUp(): void
    {
        $this->handler = $this->newHandler($this->getStore());

        parent::setUp();
    }

    protected function newHandler(SkinInstanceStore $skinInstanceStore): SkinHandler
    {
        $skinComponentStore = new SkinComponentStore($this->getContainer());
        $skinFactory = new SkinFactory(new Container());
        $skinEntityFactory = new SkinEntityFactory($skinFactory);
        $defaultSkinStore = new DefaultSkinStore();

        return new SkinHandler(
            $skinComponentStore,
            $skinEntityFactory,
            $skinInstanceStore,
            $defaultSkinStore,
            new ResolveAssignedSkinAction(
                $skinComponentStore,
                $skinEntityFactory,
                $skinFactory,
                $skinInstanceStore,
                $defaultSkinStore,
            ),
            $this->makeMobileDetector(),
            $this->makeSkinSettingsAction($skinInstanceStore),
            $this->makeRenderSettingsSkinAction(
                $skinComponentStore,
                $skinInstanceStore,
                $skinEntityFactory,
            ),
        );
    }

    protected function getPropertyValue($object, $property)
    {
        $refl = new ReflectionObject($object);
        $repoProp = $refl->getProperty($property);

        return $repoProp->getValue($object);
    }

    /**
     * @return PluginRegister&Mockery\MockInterface
     */
    protected function getContainer()
    {
        /*
         * 'module/pluginA@board/skin/pluginA@blue',
         * 'module/pluginA@forum/skin/pluginA@blue',
         */
        /** @var PluginRegister&Mockery\MockInterface $container */
        $container = Mockery::mock(PluginRegister::class);

        $skinIds = [
            'module/pluginA@board/skin/pluginA@blue' => SkinHandlerBoardBlueSkin::class,
            'module/pluginA@board/skin/pluginA@red' => SkinHandlerBoardRedSkin::class,
            'module/pluginA@forum/skin/pluginA@blue' => SkinHandlerForumBlueSkin::class,
            'module/pluginA@forum/settingsSkin/pluginA@blue' => SkinHandlerForumSettingsBlueSkin::class,
            'module/pluginA@forum/settingsSkin/pluginA@red' => SkinHandlerForumSettingsRedSkin::class,
        ];

        foreach ($skinIds as $id => $skinClass) {
            $container->shouldReceive('get')
                ->withArgs([$id])
                ->andReturn($skinClass);
        }

        $container->shouldReceive('get')
            ->withArgs(['noskin/skin'])
            ->andReturnNull();

        $container->shouldReceive('get')
            ->withArgs(['module/pluginA@board/skin'])
            ->andReturn(
                [
                    'module/pluginA@board/skin/pluginA@blue' => SkinHandlerBoardBlueSkin::class,
                    'module/pluginA@board/skin/pluginA@red' => SkinHandlerBoardRedSkin::class,
                ],
            );

        $container->shouldReceive('get')
            ->withArgs(['module/pluginA@board/settingsSkin'])
            ->andReturnNull();

        $container->shouldReceive('get')
            ->withArgs(['module/pluginA@real/settingsSkin/test'])
            ->andReturn(
                SkinHandlerRealSettingsTestSkin::class,
            );

        $container->shouldReceive('get')
            ->withArgs(['module/pluginA@real/settingsSkin'])
            ->andReturn(
                [
                    'module/pluginA@real/settingsSkin/test' => SkinHandlerRealSettingsTestSkin::class,
                ],
            );

        $container->shouldReceive('get')
            ->withArgs(['module/pluginA@real/skin/test'])
            ->andReturn(SkinHandlerRealTestSkin::class);
        $container->shouldReceive('get')
            ->withArgs(['module/pluginA@real/skin/default'])
            ->andReturn(SkinHandlerRealDefaultSkin::class);

        $container->shouldReceive('get')
            ->withArgs(['module/pluginA@real/skin'])
            ->andReturn(
                [
                    'module/pluginA@real/skin/test' => SkinHandlerRealTestSkin::class,
                ],
            );

        return $container;
    }

    protected function getStore(?callable $configureConfigStore = null): SkinInstanceStore
    {
        /** @var ConfigStore&Mockery\MockInterface $configStore */
        $configStore = Mockery::mock(ConfigStore::class);

        if ($configureConfigStore !== null) {
            $configureConfigStore($configStore);
        }

        return new SkinInstanceStore($configStore);
    }

    private function makeRenderSettingsSkinAction(
        SkinComponentStore $skinComponentStore,
        SkinInstanceStore $skinInstanceStore,
        SkinEntityFactory $skinEntityFactory,
    ): RenderSettingsSkinAction {
        /** @var ExceptionHandler&Mockery\MockInterface $exceptionHandler */
        $exceptionHandler = Mockery::mock(ExceptionHandler::class);
        /** @var ViewFactory&Mockery\MockInterface $viewFactory */
        $viewFactory = Mockery::mock(ViewFactory::class);
        /** @var Guard&Mockery\MockInterface $guard */
        $guard = Mockery::mock(Guard::class);

        return new RenderSettingsSkinAction(
            $skinComponentStore,
            $skinInstanceStore,
            $skinEntityFactory,
            new SkinErrorResponseAction(
                $exceptionHandler,
                $viewFactory,
                new SkinErrorDisplayRatingStore(new RegisterContainer()),
            ),
            $guard,
        );
    }

    private function makeMobileDetector(): MobileDetector
    {
        return new MobileDetector(
            new MobileDetect(),
            new MobileModeCookieStore(new CookieJar()),
        );
    }

    private function makeSkinSettingsAction(SkinInstanceStore $skinInstanceStore): SkinSettingsAction
    {
        return new SkinSettingsAction(
            $skinInstanceStore,
            new SkinSettingFileAction(
                $this->skinConfigStore(),
                $this->createStub(FileRepository::class),
                $this->createStub(Storage::class),
                $this->createStub(MediaManager::class),
            ),
        );
    }

    private function skinConfigStore(): SkinConfigStore
    {
        $configRepository = $this->createStub(ConfigRepository::class);

        $configRepository->method('get')->willReturn([
            'defaultSkins' => [],
            'defaultSettingsSkins' => [],
            'storage' => [
                'disk' => 'public',
                'path' => 'skins/',
            ],
        ]);

        return new SkinConfigStore($configRepository);
    }
}

/**
 * Class SkinHandlerTestSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerTestSkin extends AbstractSkin
{
    protected static bool $supportDesktop = true;

    protected static bool $supportMobile = true;

    public static ?AbstractSkin $defaultSkin = null;

    public function setDefaultSkin(AbstractSkin $skin): void
    {
        self::$defaultSkin = $skin;
    }
}

/**
 * Class AssignableSkinHandlerTestSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class AssignableSkinHandlerTestSkin extends AbstractSkin
{
    protected static $id = 'foo';
}

/**
 * Class SkinHandlerBoardBlueSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerBoardBlueSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@board/skin/pluginA@blue';
}

/**
 * Class SkinHandlerBoardRedSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerBoardRedSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@board/skin/pluginA@red';
}

/**
 * Class SkinHandlerForumBlueSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerForumBlueSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@forum/skin/pluginA@blue';
}

/**
 * Class SkinHandlerForumSettingsBlueSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerForumSettingsBlueSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@forum/settingsSkin/pluginA@blue';
}

/**
 * Class SkinHandlerForumSettingsRedSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerForumSettingsRedSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@forum/settingsSkin/pluginA@red';
}

/**
 * Class SkinHandlerRealSettingsTestSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerRealSettingsTestSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@real/settingsSkin/test';
}

/**
 * Class SkinHandlerRealTestSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerRealTestSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@real/skin/test';
}

/**
 * Class SkinHandlerRealDefaultSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandlerRealDefaultSkin extends SkinHandlerTestSkin
{
    protected static $id = 'module/pluginA@real/skin/default';
}
