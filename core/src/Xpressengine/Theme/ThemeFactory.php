<?php

/**
 * Class ThemeFactory
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\Theme\Exceptions\ThemeInvalidException;

/**
 * Class ThemeFactory
 *
 * Theme component class-string을 검증하고 실제 Theme 구현체를 생성한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeFactory
{
    /**
     * Theme 인스턴스 생성을 Laravel container에 위임한다.
     */
    public function __construct(
        private Container $container,
    ) {
    }

    /**
     * Theme 계약을 만족하는 component class-string으로 runtime Theme 구현체를 생성한다.
     *
     * @param class-string $themeComponentClass
     *
     * @throws BindingResolutionException
     * @throws ThemeInvalidException Theme 계약을 따르지 않는 component class가 등록된 경우
     */
    public function make(string $themeComponentClass, ?ConfigEntity $configEntity = null): AbstractTheme
    {
        $this->assertThemeComponentClass(
            $themeComponentClass,
        );

        $theme = $this->container->make($themeComponentClass, [
            'config' => $configEntity,
        ]);

        // container가 AbstractTheme 계약을 만족하지 않는 인스턴스를 반환하면 즉시 예외로 중단한다.
        if (! $theme instanceof AbstractTheme) {
            throw ThemeInvalidException::componentClass($theme);
        }

        // 하위 버전에서 생성된 Theme가 config를 다시 주입받을 수 있도록 보정한다.
        if ($configEntity instanceof ConfigEntity) {
            $theme->setSetting($configEntity);
        }

        return $theme;
    }

    /**
     * Registry에 등록된 component class가 Theme 계약을 만족하는지 먼저 검증한다.
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function assertThemeComponentClass(string $themeComponentClass): void
    {
        // Theme 컴포넌트 클래스가 AbstractTheme 상속 계열이 아니면 처리 대상이 아니므로 즉시 예외 처리한다.
        if (is_subclass_of($themeComponentClass, class: AbstractTheme::class, allow_string: true)) {
            return;
        }

        throw ThemeInvalidException::componentClass($themeComponentClass);
    }
}
