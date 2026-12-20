<?php

/**
 * Class RenderThemeAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Actions;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\View\View;
use Throwable;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\Theme\Values\ThemeInstanceName;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;

/**
 * 확정된 ThemeEntity에 content를 주입해 최종 theme view를 생성한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final readonly class RenderThemeAction
{
    /**
     * Theme 렌더링 경계를 담당하는 ThemeHandler를 주입한다.
     */
    public function __construct(
        private ThemeHandler $themeHandler,
        private ResolveThemeAction $resolveThemeAction,
        private ThemeErrorResponseAction $themeErrorResponseAction,
        private Guard $guard,
    ) {
    }

    /**
     * 현재 요청의 Theme로 content를 감싼다.
     *
     * @throws BindingResolutionException
     * @throws Throwable
     */
    public function renderAssignedTheme(mixed $content): mixed
    {
        return $this->executeWithErrorPolicy(
            callback: function () use ($content): mixed {
                $theme = $this->themeHandler->resolveAssignedTheme();

                if (! $theme instanceof ThemeEntity) {
                    return $content;
                }

                return $this->renderThemeEntity($theme, $content);
            },
        );
    }

    /**
     * Theme instance name으로 ThemeEntity를 해석한 뒤 content를 감싼다.
     *
     * @throws BindingResolutionException
     * @throws Throwable
     */
    public function renderThemeInstance(string $themeInstanceName, mixed $content): mixed
    {
        return $this->executeWithErrorPolicy(
            callback: function () use ($themeInstanceName, $content): mixed {
                $theme = $this->resolveThemeEntity($themeInstanceName);

                if (! $theme instanceof ThemeEntity) {
                    return $content;
                }

                return $this->renderThemeEntity($theme, $content);
            },
        );
    }

    /**
     * Theme instance 저장 name 또는 공개 id를 ThemeEntity로 해석한다.
     *
     * @throws BindingResolutionException
     */
    private function resolveThemeEntity(string $themeInstanceName): ?ThemeEntity
    {
        return $this->resolveThemeAction->resolve(
            $this->resolveThemeInstanceId($themeInstanceName),
        );
    }

    /**
     * Theme view에 content 슬롯을 주입한다.
     */
    private function renderThemeEntity(ThemeEntity $theme, mixed $content): mixed
    {
        $themeView = $theme->render();

        if ($themeView instanceof View) {
            return $themeView->with('content', $content);
        }

        return $themeView;
    }

    /**
     * ConfigManager 저장 name을 공개 theme instance id로 되돌린다.
     */
    private function resolveThemeInstanceId(string $themeInstanceName): string
    {
        if (! str_starts_with($themeInstanceName, ThemeInstanceName::prefix())) {
            return $themeInstanceName;
        }

        return substr($themeInstanceName, strlen(ThemeInstanceName::prefix()));
    }

    /**
     * Theme 최종 렌더링 경계를 공통 오류 노출 정책으로 감싼다.
     *
     * @param callable(): mixed $callback
     *
     * @throws Throwable
     */
    private function executeWithErrorPolicy(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $throwable) {
            return $this->themeErrorResponseAction->toResponse(
                $throwable,
                $this->resolveCurrentUser(),
            );
        }
    }

    /**
     * 인증 guard에서 Theme 렌더링 주체를 해석한다.
     */
    private function resolveCurrentUser(): UserInterface
    {
        $guardUser = $this->guard->user();

        return $guardUser instanceof UserInterface ? $guardUser : new Guest;
    }
}
