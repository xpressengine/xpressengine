<?php

/**
 * Class ThemeRenderer
 *
 * @category    Tests
 * @package     Tests\Fixtures
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory;
use Mockery;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Theme\Actions\RenderThemeAction;
use Xpressengine\Theme\Actions\ResolveThemeAction;
use Xpressengine\Theme\Actions\ThemeErrorResponseAction;
use Xpressengine\Theme\Stores\ThemeComponentStore;
use Xpressengine\Theme\Stores\ThemeEntityCacheStore;
use Xpressengine\Theme\Stores\ThemeErrorDisplayRatingStore;
use Xpressengine\Theme\Stores\ThemeInstanceHierarchyStore;
use Xpressengine\Theme\Stores\ThemeInstanceStore;
use Xpressengine\Theme\ThemeEntityFactory;
use Xpressengine\Theme\ThemeFactory;
use Xpressengine\Theme\ThemeHandler;

final class ThemeRenderer
{
    public static function make(
        ThemeHandler $handler,
        ?Guard $guard = null,
        ?ThemeErrorResponseAction $errors = null
    ): RenderThemeAction
    {
        $config = Mockery::mock(ConfigManager::class);
        $resolver = new ResolveThemeAction(
            new ThemeComponentStore(Mockery::mock(PluginRegister::class)),
            new ThemeInstanceStore($config, new ThemeInstanceHierarchyStore($config)),
            new ThemeEntityCacheStore(sys_get_temp_dir()),
            new ThemeEntityFactory(new ThemeFactory(new Container)),
        );

        return new RenderThemeAction(
            $handler,
            $resolver,
            $errors ?? new ThemeErrorResponseAction(
                Mockery::mock(ExceptionHandler::class),
                Mockery::mock(Factory::class),
                new ThemeErrorDisplayRatingStore(new RegisterContainer),
            ),
            $guard ?? Mockery::mock(Guard::class),
        );
    }
}
