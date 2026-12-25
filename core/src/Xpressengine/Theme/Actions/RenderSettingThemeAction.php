<?php

/**
 * Class RenderSettingThemeAction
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

use Illuminate\Contracts\Auth\Guard;
use Throwable;
use Xpressengine\Theme\Exceptions\ThemeNotSupportedException;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\Values\ThemeInstanceName;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;

/**
 * Class RenderSettingThemeAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class RenderSettingThemeAction
{
    public function __construct(
        private ResolveThemeAction $resolveThemeAction,
        private ThemeErrorResponseAction $themeErrorResponseAction,
        private Guard $guard,
    ) {
    }

    public function renderSetting(string $themeInstanceName): string
    {
        try {
            $entity = $this->resolveThemeAction->resolve($this->resolveThemeInstanceId($themeInstanceName));

            if (! $entity instanceof ThemeEntity || ! $entity->hasSetting()) {
                throw ThemeNotSupportedException::setting();
            }

            return $entity->renderSetting();
        } catch (Throwable $error) {
            return $this->themeErrorResponseAction->toResponse($error, $this->resolveCurrentUser());
        }
    }

    private function resolveCurrentUser(): UserInterface
    {
        $user = $this->guard->user();

        return $user instanceof UserInterface ? $user : new Guest();
    }

    private function resolveThemeInstanceId(string $themeInstanceName): string
    {
        $prefix = ThemeInstanceName::prefix();

        return str_starts_with($themeInstanceName, $prefix)
            ? substr($themeInstanceName, strlen($prefix))
            : $themeInstanceName;
    }
}
