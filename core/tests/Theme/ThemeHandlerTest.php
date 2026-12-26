<?php

/**
 * Class ThemeHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Theme;

require_once 'TestTheme.php';

use Detection\MobileDetect;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Cookie\QueueingFactory;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Mobile\Stores\MobileModeCookieStore;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Theme\Actions\RenderSettingThemeAction;
use Xpressengine\Theme\Actions\ResolveAssignedThemeAction;
use Xpressengine\Theme\Actions\ResolveThemeAction;
use Xpressengine\Theme\Actions\ThemeErrorResponseAction;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\Theme\Stores\SiteThemeConfigStore;
use Xpressengine\Theme\Stores\ThemeComponentStore;
use Xpressengine\Theme\Stores\ThemeEntityCacheStore;
use Xpressengine\Theme\Stores\ThemeErrorDisplayRatingStore;
use Xpressengine\Theme\Stores\ThemeInstanceHierarchyStore;
use Xpressengine\Theme\Stores\ThemeInstanceStore;
use Xpressengine\Theme\Stores\ThemeSelectionStore;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeEntityFactory;
use Xpressengine\Theme\ThemeFactory;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class ThemeHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_theme(): void
    {
        $config = $this->getConfig();
        $config->shouldReceive('get')
            ->with('theme.settings.theme/pluginA@blue', true)
            ->once()
            ->andReturnNull();
        $config->shouldReceive('get')
            ->with('theme.settings.theme/pluginA@red', true)
            ->once()
            ->andReturnNull();

        $id = 'theme/pluginA@blue';
        $handler = $this->getHandler(null, $config);
        $theme = $handler->getTheme($id);

        $this->assertInstanceOf(ThemeEntity::class, $theme);
        $this->assertSame(BlueThemeFixture::class, $theme->getComponentClass());

        $id = 'theme/pluginA@red';
        $theme = $handler->getTheme($id);

        $this->assertInstanceOf(ThemeEntity::class, $theme);
        $this->assertSame(RedThemeFixture::class, $theme->getComponentClass());
    }

    public function test_get_all_theme(): void
    {
        $config = $this->getConfig();
        $config->shouldReceive('get')
            ->andReturnNull();

        $handler = $this->getHandler(null, $config);
        $themes = $handler->getAllTheme();

        $this->assertCount(2, $themes);

        $id = 'theme/pluginA@blue';
        $theme = $themes[$id];

        $this->assertEquals($id, $theme->getId());
    }

    public function test_selected_theme(): void
    {
        $config = $this->getConfig();
        $config->shouldReceive('get')
            ->andReturnNull();

        $handler = $this->getHandler(null, $config);
        $currentTheme = $handler->getSelectedTheme();

        $this->assertNull($currentTheme);

        $id = 'theme/pluginA@blue';
        $handler->selectTheme($id);
        $currentTheme = $handler->getSelectedTheme();

        $this->assertEquals($id, $currentTheme->getId());

        $id = 'settingsTheme/pluginA@blue';
        $handler->selectTheme($id);
        $currentTheme = $handler->getSelectedTheme();

        $this->assertEquals($id, $currentTheme->getId());
    }

    public function test_deselect_theme(): void
    {
        $config = $this->getConfig();
        $config->shouldReceive('get')
            ->andReturnNull();

        $container = $this->getRegister();

        $themeClassMock = $this->makeThemeMock('theme/xpressengine@blank');

        $container->shouldReceive('get')
            ->withArgs(['theme/xpressengine@blank'])
            ->once()
            ->andReturn($themeClassMock);

        $handler = $this->getHandler($container, $config);

        // set
        $id = 'theme/pluginA@blue';
        $handler->selectTheme($id);

        // unset
        $handler->deselectTheme();

        $this->assertInstanceOf(
            '\Xpressengine\Theme\ThemeEntity',
            $handler->getSelectedTheme(),
        );
        $this->assertEquals(
            'theme/xpressengine@blank',
            $handler
                ->getSelectedTheme()
                ->getId(),
        );
    }

    public function test_set_site_theme(): void
    {
        $config = $this->getConfig();
        $stored = [];

        $config->shouldReceive('getVal')
            ->with('theme.setting.siteTheme')
            ->andReturn(null, ['desktop' => 'theme/pluginA@blue']);
        $config->shouldReceive('get')
            ->with('theme.setting.siteTheme')
            ->andReturnNull();
        $config->shouldReceive('setVal')
            ->once()
            ->with(
                'theme.setting.siteTheme',
                [
                    'desktop' => 'theme/pluginA@blue',
                ],
            )
            ->andReturnUsing(function ($key, $value) use (&$stored) {
                $stored[$key] = $value;
            });
        $config->shouldReceive('setVal')
            ->once()
            ->with(
                'theme.setting.siteTheme',
                [
                    'desktop' => 'theme/pluginA@blue',
                    'mobile' => 'theme/pluginA@red',
                ],
            )
            ->andReturnUsing(function ($key, $value) use (&$stored) {
                $stored[$key] = $value;
            });

        $handler = $this->getHandler(null, $config);
        $handler->setSiteTheme('theme/pluginA@blue');
        $handler->setSiteTheme('theme/pluginA@red', 'mobile');

        $this->assertSame(
            [
                'theme.setting.siteTheme' => [
                    'desktop' => 'theme/pluginA@blue',
                    'mobile' => 'theme/pluginA@red',
                ],
            ],
            $stored,
        );
    }

    public function test_get_site_theme(): void
    {
        $config = $this->getConfig();

        $config->shouldReceive('getVal')
            ->with('theme.setting.siteTheme')
            ->times(3)
            ->andReturn([
                'desktop' => 'theme/pluginA@blue',
                'mobile' => 'theme/pluginA@red',
            ]);

        $this->assertEquals(
            'theme/pluginA@blue',
            $this->getHandler(null, $config)->getSiteThemeId('desktop'),
        );
        $this->assertEquals(
            'theme/pluginA@red',
            $this->getHandler(null, $config)->getSiteThemeId('mobile'),
        );
        $this->assertCount(2, $this->getHandler(null, $config)->getSiteThemeId());
    }

    public function test_missing_site_theme_resets_selection(): void
    {
        $config = $this->getConfig();
        $config->shouldReceive('getVal')
            ->with('theme.setting.siteTheme')
            ->andReturnNull();
        $config->shouldReceive('get')
            ->with('theme.setting.siteTheme')
            ->andReturnNull();

        $handler = $this->getHandler(null, $config);
        $handler->selectTheme('theme/pluginA@blue');
        $handler->selectSiteTheme('mobile');

        $this->assertNull($handler->getSelectedTheme());
    }

    public function test_plain_laravel_request_defaults_to_desktop(): void
    {
        $previous = Container::getInstance();
        $container = new Container;
        $container->instance('request', \Illuminate\Http\Request::create('/'));
        Container::setInstance($container);

        try {
            $resolver = $this->getHandler()->getMobileResolver();

            $this->assertFalse($resolver());
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_explicit_device_overrides_mobile_resolver(): void
    {
        $config = $this->getConfig();

        $config->shouldReceive('getVal')
            ->with('theme.setting.siteTheme')
            ->andReturn([
                'desktop' => 'theme/pluginA@blue',
                'mobile' => 'theme/pluginA@red',
            ]);

        $config->shouldReceive('get')->andReturnNull();
        $handler = $this->getHandler(null, $config);
        $handler->setMobileResolver(static fn (): bool => true);
        $handler->selectSiteTheme();

        $this->assertSame('theme/pluginA@red', $handler->getSelectedTheme()->getId());

        $handler->selectSiteTheme('desktop');

        $this->assertSame('theme/pluginA@blue', $handler->getSelectedTheme()->getId());
    }

    public function test_full_id_cache_clears_on_write(): void
    {
        $config = $this->getConfig();
        $config->shouldReceive('get')
            ->with('theme.settings.theme/pluginA@blue.0', true)
            ->twice()
            ->andReturnNull();
        $config->shouldReceive('get')
            ->with('theme.settings.theme/pluginA@blue.1', true)
            ->once()
            ->andReturnNull();
        $config->shouldReceive('setVal')
            ->with('theme.settings.theme/pluginA@blue.0.layout.color', 'blue')
            ->once();

        $handler = $this->getHandler(null, $config);
        $first = $handler->getTheme('theme/pluginA@blue.0');

        $this->assertSame($first, $handler->getTheme('theme/pluginA@blue.0'));
        $this->assertNotSame($first, $handler->getTheme('theme/pluginA@blue.1'));

        $handler->setThemeInstanceValue('theme/pluginA@blue.0', ['layout', 'color'], 'blue');

        $this->assertNotSame($first, $handler->getTheme('theme/pluginA@blue.0'));
    }

    public function test_get_theme_instance(): void
    {
        $config = $this->getConfig();
        $instance = new ConfigEntity(['name' => 'theme.settings.theme/pluginA@blue']);

        $config->shouldReceive('get')
            ->with('theme.settings.theme/pluginA@blue', true)
            ->once()
            ->andReturn($instance);

        $this->assertSame(
            $instance,
            $this->getHandler(null, $config)->getThemeInstance('theme/pluginA@blue'),
        );
    }

    public function test_set_theme_config(): void
    {
        $config = $this->getConfig();
        $stored = [];

        $config->shouldReceive('set')
            ->with('theme.settings.theme/pluginA@blue', ['config'])
            ->once()
            ->andReturnUsing(function ($key, $value) use (&$stored) {
                $stored[$key] = $value;
            });

        $this->getHandler(null, $config)
            ->setThemeInstance('theme/pluginA@blue', ['config']);

        $this->assertSame(
            [
                'theme.settings.theme/pluginA@blue' => [
                    'config',
                ],
            ],
            $stored,
        );
    }

    public function test_set_theme_config_value(): void
    {
        $config = $this->getConfig();
        $stored = [];

        $config->shouldReceive('setVal')
            ->with('theme.settings.theme/pluginA@blue.mainmenu', 'config')
            ->once()
            ->andReturnUsing(function ($key, $value) use (&$stored) {
                $stored[$key] = $value;
            });

        $this->getHandler(null, $config)->setThemeInstance(
            'theme/pluginA@blue',
            'mainmenu',
            'config',
        );

        $this->assertSame(
            ['theme.settings.theme/pluginA@blue.mainmenu' => 'config'],
            $stored,
        );
    }

    public function test_saves_explicit_null_and_legacy_arrays(): void
    {
        $config = $this->getConfig();
        $stored = [];

        $config->shouldReceive('setVal')
            ->once()
            ->with(
                'theme.settings.theme/pluginA@blue.mainmenu',
                null,
            )
            ->andReturnUsing(function ($key, $value) use (&$stored) {
                $stored[$key] = $value;
            });
        $config->shouldReceive('set')
            ->once()
            ->with(
                'theme.settings.theme/pluginA@blue',
                ['title' => '한글'],
            )
            ->andReturnUsing(function ($key, $value) use (&$stored) {
                $stored[$key] = $value;
            });

        $handler = $this->getHandler(null, $config);
        $handler->setThemeInstance('theme/pluginA@blue', 'mainmenu', null);
        $handler->setThemeInstance('theme/pluginA@blue', ['title' => '한글'], null);

        $this->assertSame(
            [
                'theme.settings.theme/pluginA@blue.mainmenu' => null,
                'theme.settings.theme/pluginA@blue' => [
                    'title' => '한글',
                ],
            ],
            $stored,
        );
    }

    public function test_missing_instance_check_creates_no_defaults(): void
    {
        $config = $this->getConfig();
        $config->shouldReceive('get')
            ->with('theme.settings.theme/pluginA@blue')
            ->once()
            ->andReturn(null);
        $config->shouldNotReceive('set');
        $handler = $this->getHandler(null, $config);

        $this->assertFalse($handler->hasThemeInstance('theme/pluginA@blue'));
    }

    public function test_isolated_config_saves_refresh_selection(): void
    {
        $component = new class extends AbstractTheme
        {
            public function render()
            {
                return $this->config->get('label');
            }
        };

        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);
        $register->shouldReceive('get')
            ->with('theme/test@theme')
            ->andReturn($component::class);

        $config = $this->getConfig();

        $firstConfig = new ConfigEntity([
            'name' => 'theme.settings.theme/test@theme.0',
            'vars' => '{"label":"first"}',
        ]);

        $config->shouldReceive('get')
            ->with(
                'theme.settings.theme/test@theme.0',
                true,
            )
            ->andReturnUsing(function () use (&$firstConfig) {
                return $firstConfig;
            });
        $config->shouldReceive('get')
            ->with('theme.settings.theme/test@theme.1', true)
            ->andReturn(new ConfigEntity([
                'name' => 'theme.settings.theme/test@theme.1',
                'vars' => '{"label":"second"}',
            ]));
        $config->shouldReceive('set')
            ->with(
                'theme.settings.theme/test@theme.0',
                ['label' => 'updated'],
            )
            ->andReturnUsing(function () use (&$firstConfig) {
                $firstConfig = new ConfigEntity([
                    'name' => 'theme.settings.theme/test@theme.0',
                    'vars' => '{"label":"updated"}',
                ]);
            });

        $handler = $this->getHandler($register, $config);
        $first = $handler->getTheme('theme/test@theme.0');
        $second = $handler->getTheme('theme/test@theme.1');

        $this->assertSame('first', $first->render());
        $this->assertSame('second', $second->render());

        $handler->selectTheme('theme/test@theme.0');

        $this->assertSame('first', $handler->getSelectedTheme()->render());

        $handler->setThemeInstance('theme/test@theme.0', ['label' => 'updated']);

        $this->assertSame('updated', $handler->getSelectedTheme()->render());
    }

    protected function getHandler(
        $register = null,
        $config = null,
        $view = null,
        $blankTheme = 'theme/xpressengine@blank',
    ) {
        if ($register === null) {
            $register = $this->getRegister();
        }

        if ($config === null) {
            $config = $this->getConfig();
        }

        if ($view === null) {
            $view = $this->getViewFactory();
        }

        $components = new ThemeComponentStore($register);
        $instances = new ThemeInstanceStore(
            $config,
            new ThemeInstanceHierarchyStore($config),
        );

        $site = new SiteThemeConfigStore($config);
        $cache = new ThemeEntityCacheStore(sys_get_temp_dir());
        $selection = new ThemeSelectionStore($blankTheme);
        $factory = new ThemeEntityFactory(new ThemeFactory(new Container));
        $resolve = new ResolveThemeAction($components, $instances, $cache, $factory);
        $mobile = new MobileDetector(
            new MobileDetect,
            new MobileModeCookieStore(Mockery::mock(QueueingFactory::class)),
        );

        $errors = new ThemeErrorResponseAction(
            Mockery::mock(ExceptionHandler::class),
            $view,
            new ThemeErrorDisplayRatingStore(new RegisterContainer),
        );

        return new ThemeHandler(
            $components,
            $instances,
            $site,
            $cache,
            $selection,
            new ResolveAssignedThemeAction($site, $selection, $mobile, $resolve),
            $view,
            new RenderSettingThemeAction($resolve, $errors, Mockery::mock(Guard::class)),
            $resolve,
        );
    }

    /**
     * @return PluginRegister&MockInterface
     */
    protected function getRegister()
    {
        /*
         * 'theme/pluginA@blue',
         * 'theme/pluginA@red',
         */
        /** @var PluginRegister&MockInterface $container */
        $container = Mockery::mock(PluginRegister::class);

        // register blue theme
        $id1 = 'theme/pluginA@blue';
        $themeClassMock1 = $this->makeThemeMock($id1);

        $container->shouldReceive('get')
            ->withArgs([$id1])
            ->andReturn($themeClassMock1);

        // register red theme
        $id2 = 'theme/pluginA@red';
        $themeClassMock2 = $this->makeThemeMock($id2);

        $container->shouldReceive('get')
            ->withArgs([$id2])
            ->andReturn($themeClassMock2);

        $container->shouldReceive('get')
            ->withArgs(['theme'])
            ->andReturn(
                [
                    $id1 => $themeClassMock1,
                    $id2 => $themeClassMock2,
                ],
            );

        // register blue settingsTheme
        $id1 = 'settingsTheme/pluginA@blue';
        $manage_themeClassMock1 = $this->makeThemeMock($id1);

        $container->shouldReceive('get')
            ->withArgs([$id1])
            ->andReturn($manage_themeClassMock1);

        // register red manage_theme
        $id2 = 'settingsTheme/pluginA@red';
        $manage_themeClassMock2 = $this->makeThemeMock($id2);

        $container->shouldReceive('get')
            ->withArgs([$id2])
            ->andReturn($manage_themeClassMock2);

        $container->shouldReceive('get')
            ->withArgs(['settingsTheme'])
            ->andReturn(
                [
                    $id1 => $manage_themeClassMock1,
                    $id2 => $manage_themeClassMock2,
                ],
            );

        return $container;
    }

    /**
     * @param string $id
     *
     * @return class-string<TestTheme>
     */
    protected function makeThemeMock($id)
    {
        return match ($id) {
            'theme/pluginA@blue' => BlueThemeFixture::class,
            'theme/pluginA@red' => RedThemeFixture::class,
            'settingsTheme/pluginA@blue' => BlueSettingsThemeFixture::class,
            'settingsTheme/pluginA@red' => RedSettingsThemeFixture::class,
            'theme/xpressengine@blank' => BlankThemeFixture::class,
        };
    }

    /**
     * @return ConfigManager&MockInterface
     */
    protected function getConfig()
    {
        /** @var ConfigManager&MockInterface $config */
        $config = Mockery::mock('Xpressengine\Config\ConfigManager');

        return $config;
    }

    /**
     * @return Factory&MockInterface
     */
    protected function getViewFactory()
    {
        return Mockery::mock('\Illuminate\Contracts\View\Factory');
    }
}

/**
 * Class BlueThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BlueThemeFixture extends TestTheme
{
    protected static $id = 'theme/pluginA@blue';
}

/**
 * Class RedThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RedThemeFixture extends TestTheme
{
    protected static $id = 'theme/pluginA@red';
}

/**
 * Class BlueSettingsThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BlueSettingsThemeFixture extends TestTheme
{
    protected static $id = 'settingsTheme/pluginA@blue';
}

/**
 * Class RedSettingsThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RedSettingsThemeFixture extends TestTheme
{
    protected static $id = 'settingsTheme/pluginA@red';
}

/**
 * Class BlankThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BlankThemeFixture extends TestTheme
{
    protected static $id = 'theme/xpressengine@blank';
}
