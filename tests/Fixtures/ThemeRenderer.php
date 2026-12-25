<?php

/**
 * Class ThemeRenderer
 *
 * @category    Tests
 * @package     Tests\Fixtures
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory;
use Mockery;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Theme\Actions\RenderThemeAction;
use Xpressengine\Theme\Actions\ThemeErrorResponseAction;
use Xpressengine\Theme\Stores\ThemeErrorDisplayRatingStore;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class ThemeRenderer
 *
 * @category    Tests
 * @package     Tests\Fixtures
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeRenderer
{
    public static function make(
        ThemeHandler $handler,
        ?Guard $guard = null,
        ?ThemeErrorResponseAction $errors = null
    ): RenderThemeAction {
        return new RenderThemeAction(
            $handler,
            $errors ?? new ThemeErrorResponseAction(
                Mockery::mock(ExceptionHandler::class),
                Mockery::mock(Factory::class),
                new ThemeErrorDisplayRatingStore(new RegisterContainer()),
            ),
            $guard ?? Mockery::mock(Guard::class),
        );
    }
}
