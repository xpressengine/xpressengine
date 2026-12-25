<?php

/**
 * Class ThemeEntityFactory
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
use Xpressengine\Config\ConfigEntity;

/**
 * Class ThemeEntityFactory
 *
 * Theme component를 생성한 뒤 ThemeEntity로 조합한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeEntityFactory
{
    /**
     * ThemeFactory를 주입받아 ThemeEntity 조합만 담당한다.
     */
    public function __construct(
        private ThemeFactory $themeFactory,
    ) {
    }

    /**
     * Theme 구현체를 생성한 뒤 Entity로 감싼다.
     *
     * @param class-string $themeComponentClass
     *
     * @throws BindingResolutionException
     */
    public function make(string $themeComponentClass, ?ConfigEntity $configEntity = null): ThemeEntity
    {
        $themeComponent = $this->themeFactory->make(
            $themeComponentClass,
            $configEntity,
        );

        return new ThemeEntity($themeComponent);
    }
}
