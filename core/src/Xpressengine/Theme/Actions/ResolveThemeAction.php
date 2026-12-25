<?php

/**
 * Class ResolveThemeAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Actions;

use Illuminate\Contracts\Container\BindingResolutionException;
use Xpressengine\Theme\Stores\ThemeComponentStore;
use Xpressengine\Theme\Stores\ThemeEntityCacheStore;
use Xpressengine\Theme\Stores\ThemeInstanceStore;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeEntityFactory;

/**
 * Class ResolveThemeAction
 *
 * Theme component id 또는 공개 theme instance id를 ThemeEntity로 해석한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ResolveThemeAction
{
    public function __construct(
        private ThemeComponentStore $themeComponentStore,
        private ThemeInstanceStore $themeInstanceStore,
        private ThemeEntityCacheStore $themeEntityCacheStore,
        private ThemeEntityFactory $themeEntityFactory,
    ) {
    }

    /**
     * 등록된 Theme component class와 instance config를 결합한 ThemeEntity를 반환한다.
     *
     * @throws BindingResolutionException
     */
    public function resolve(string $themeIdentifier): ?ThemeEntity
    {
        $themeComponentId = $this->themeComponentStore->normalizeThemeComponentId(
            $themeIdentifier,
        );

        $themeComponentClass = $this->themeComponentStore->findThemeComponentClass(
            $themeComponentId,
        );

        if ($themeComponentClass === null) {
            return null;
        }

        return $this->themeEntityCacheStore->remember(
            $themeIdentifier,
            fn (): ThemeEntity => $this->themeEntityFactory->make(
                $themeComponentClass,
                $this->themeInstanceStore->loadThemeInstance($themeIdentifier),
            ),
        );
    }
}
