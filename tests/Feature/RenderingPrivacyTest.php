<?php

/**
 * Class RenderingPrivacyTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Error;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\HtmlString;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\RenderingTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Skin\Actions\RenderSkinAction;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\Providers\SkinBindServiceProvider;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Stores\UIObjectErrorDisplayRatingStore;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class RenderingPrivacyTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class RenderingPrivacyTest extends RenderingTestCase
{
    public static function privacyCases(): array
    {
        return [[
            true,
            Rating::GUEST,
            false,
        ],
            [
                false,
                Rating::SUPER,
                false,
            ],
            [
                true,
                Rating::USER,
                false,
            ],
            [
                true,
                Rating::SUPER,
                true,
            ]];
    }

    #[DataProvider('privacyCases')]
    public function test_skin_and_missing_uio_respect_debug_rating_privacy(
        bool $debug,
        string $rating,
        bool $visible,
    ): void {
        $this->app['config']->set('app.debug', $debug);

        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn($rating);

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->andReturn($user);

        /** @var AuthFactory&MockInterface $auth */
        $auth = Mockery::mock(AuthFactory::class);
        $auth->shouldReceive('guard')->andReturn($guard);
        $this->app->instance('auth', $auth);

        /** @var ExceptionHandler&MockInterface $handler */
        $handler = Mockery::mock(ExceptionHandler::class);
        $handler->shouldReceive('report')
            ->times($visible ? 2 : 1)
            ->with(Mockery::type(Error::class));
        $this->app->instance(ExceptionHandler::class, $handler);

        $prototype = new class() extends AbstractSkin
        {
            protected function broken()
            {
                throw new Error('secret <unsafe>');
            }
        };

        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);
        $register->shouldReceive('get')
            ->with('test')
            ->andReturn($prototype::class);
        $register->shouldReceive('get')
            ->with('uiobject/missing<script>')
            ->andReturnNull();
        $this->app->instance(PluginRegister::class, $register);
        $this->app->register(SkinBindServiceProvider::class);

        /** @var ConfigManager&MockInterface $store */
        $store = Mockery::mock(ConfigManager::class);
        $store->shouldReceive('getPureVal')
            ->with('skins.selected.target.desktop')
            ->andReturn('test');
        $store->shouldReceive('getPureVal')
            ->with('skins.configs.target.test', [])
            ->andReturn([]);
        $this->app->instance(SkinInstanceStore::class, new SkinInstanceStore($store));
        $renderer = $this->app->make(RenderSkinAction::class);
        $result = $renderer->renderTargetSkin('target', 'broken');

        if ($visible) {
            $this->assertStringContainsString('Skin Error', $result);
            $this->assertStringContainsString('secret &lt;unsafe&gt;', $result);

            mkdir($this->directory.'/skin', 0755, true);

            file_put_contents(
                $this->directory.'/skin/error.blade.php',
                '<p>custom {{ $message }}</p>',
            );

            $this->app['view']->getFinder()
                ->prependLocation($this->directory);
            $this->app['view']->getFinder()->flush();

            $this->assertSame(
                '<p>custom secret &lt;unsafe&gt;</p>',
                $renderer->renderTargetSkin('target', 'broken'),
            );
        } else {
            $this->assertSame('', $result);
        }

        $result = uio('missing<script>');

        $this->assertInstanceOf(HtmlString::class, $result);
        $this->assertSame($visible, str_contains((string) $result, 'missing&lt;script&gt;'));
        $this->assertStringNotContainsString('<script>', (string) $result);
    }

    #[DataProvider('privacyCases')]
    public function test_ui_object_errors_stay_private_outside_authorized_debug(
        bool $debug,
        string $rating,
        bool $visible,
    ): void {
        $this->app['config']->set('app.debug', $debug);

        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn($rating);

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->andReturn($user);

        /** @var AuthFactory&MockInterface $auth */
        $auth = Mockery::mock(AuthFactory::class);
        $auth->shouldReceive('guard')->andReturn($guard);
        $this->app->instance('auth', $auth);

        /** @var ExceptionHandler&MockInterface $handler */
        $handler = Mockery::mock(ExceptionHandler::class);
        $handler->shouldReceive('report')
            ->once()
            ->with(Mockery::type(Error::class));
        $this->app->instance(ExceptionHandler::class, $handler);

        $object = new class() extends AbstractUIObject
        {
            public function render()
            {
                throw new Error('private database path');
            }
        };

        if ($visible) {
            $this->expectException(Error::class);
            $this->expectExceptionMessage('private database path');
        }

        $this->assertSame('', (string) $object);
    }

    public function test_ui_object_checks_alias_and_registry_before_handler(): void
    {
        $this->app['config']->set('app.debug', true);
        $this->app['config']->set('xe.uiobject.aliases', ['missing' => 'test@missing']);

        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn(Rating::USER);

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->andReturn($user);

        /** @var AuthFactory&MockInterface $auth */
        $auth = Mockery::mock(AuthFactory::class);
        $auth->shouldReceive('guard')->andReturn($guard);
        $this->app->instance('auth', $auth);

        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);
        $register->shouldReceive('get')
            ->with('uiobject/test@missing')
            ->twice()
            ->andReturnNull();
        $this->app->instance(PluginRegister::class, $register);

        $ratings = $this->app->make(UIObjectErrorDisplayRatingStore::class);
        $ratings->addDisplayRating(Rating::USER);

        $this->assertStringContainsString('missing', uio('missing')->toHtml());

        $ratings->replaceDisplayRatings([]);

        $this->assertSame('', uio('missing')->toHtml());
    }
}
