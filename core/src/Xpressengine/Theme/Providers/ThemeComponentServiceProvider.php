<?php

/**
 * Class ThemeComponentServiceProvider
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Theme\Components\UIObjects\ThemeSelectUIObject;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\Theme\Exceptions\ThemeInvalidException;

/**
 * Class ThemeComponentServiceProvider
 *
 * Theme 관련 기본 component를 PluginRegister에 등록한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeComponentServiceProvider extends ServiceProvider
{
    /**
     * Theme 설정 화면에서 사용하는 기본 UIObject component 목록이다.
     *
     * @var list<class-string>
     */
    private const array COMPONENTS = [
        ThemeSelectUIObject::class,
    ];

    /**
     * PluginRegister 해결 시점에 Theme 관련 컴포넌트 등록을 연결한다.
     */
    public function register(): void
    {
        $this->app->resolving(
            abstract: PluginRegister::class,
            callback: function (PluginRegister $pluginRegister): void {
                $this->registerBlankTheme($pluginRegister);
                $this->registerComponents($pluginRegister);
            },
        );
    }

    /**
     * 설정의 blank theme를 PluginRegister에 등록한다.
     */
    private function registerBlankTheme(PluginRegister $pluginRegister): void
    {
        $blankThemeComponentClass = $this->resolveBlankThemeComponentClass();

        if ($pluginRegister->get($blankThemeComponentClass::getId()) !== null) {
            return;
        }

        $pluginRegister->add($blankThemeComponentClass);
    }

    /**
     * Theme 기본 컴포넌트 목록을 PluginRegister에 등록한다.
     */
    private function registerComponents(PluginRegister $pluginRegister): void
    {
        foreach (self::COMPONENTS as $component) {
            if ($pluginRegister->get($component::getId()) !== null) {
                continue;
            }

            $pluginRegister->add($component);
        }
    }

    /**
     * 설정의 blank theme component class-string이 Theme 계약을 만족하는지 검증한다.
     *
     * @return class-string<AbstractTheme>
     *
     * @throws ThemeInvalidException
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function resolveBlankThemeComponentClass(): string
    {
        $blankThemeComponentClass = $this->app->make('config')->get(
            key: 'xe.theme.blank',
        );

        // blank theme는 AbstractTheme 계약을 만족하는 component class만 허용한다.
        if (
            ! is_string($blankThemeComponentClass)
            || ! is_subclass_of(
                $blankThemeComponentClass,
                class: AbstractTheme::class,
                allow_string: true,
            )
        ) {
            throw ThemeInvalidException::componentClass($blankThemeComponentClass);
        }

        return $blankThemeComponentClass;
    }
}
