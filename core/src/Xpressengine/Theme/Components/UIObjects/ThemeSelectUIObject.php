<?php

/**
 * Class ThemeSelectUIObject
 *
 * @category    UIObjects
 * @package     Xpressengine\Theme\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Components\UIObjects;

use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\UIObject\AbstractUIObject;

/**
 * Class ThemeSelectUIObject
 *
 * @category    UIObjects
 * @package     App\UIObjects\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeSelectUIObject extends AbstractUIObject
{
    private const string ARG_THEMES = 'themes';

    private const string ARG_SELECTED_THEME = 'selectedTheme';

    private const string ARG_PREFIX_NAME = 'prefixName';

    private const string ARG_PREVIEW = 'preview';

    protected static $id = 'uiobject/xpressengine@themeSelect';

    protected $view = 'uiobjects.theme.themeSelect';

    public function __construct(
        private readonly ThemeHandler $themeHandler,
        array $args = [],
    ) {
        parent::__construct($args);
    }

    public function render(): string
    {
        $themes = $this->resolveThemes($this->themeHandler);
        $blankThemeComponentId = $this->themeHandler->blankThemeComponentId();
        $blankTheme = $this->extractBlankTheme($themes, $blankThemeComponentId);
        $selectedThemeId = $this->resolveSelectedThemeIdentifier();

        $this->loadAssets();

        $viewData = [
            'themes' => $themes,
            'selectedThemeId' => $selectedThemeId,
            'prefix' => $this->prefixName(),
            'previewLink' => $this->previewLink(),
            'blankTheme' => $blankTheme,
        ];
        $this->template = view($this->view, $viewData)->render();

        return parent::render();
    }

    private function resolveThemes(ThemeHandler $themeHandler): array
    {
        $themes = array_get($this->arguments, key: self::ARG_THEMES);

        if (is_array($themes)) {
            return $themes;
        }

        return $themeHandler->getAllTheme();
    }

    private function extractBlankTheme(array &$themes, string $blankThemeComponentId): mixed
    {
        if (! array_key_exists($blankThemeComponentId, $themes)) {
            return null;
        }

        $blankTheme = $themes[$blankThemeComponentId];
        unset($themes[$blankThemeComponentId]);

        return $blankTheme;
    }

    private function resolveSelectedThemeIdentifier(): array
    {
        $selection = $this->arguments[self::ARG_SELECTED_THEME] ?? $this->themeHandler->getSiteThemeId();
        $fallback = is_string($selection) ? $selection : '';

        return [
            'desktop' => $selection['desktop'] ?? $fallback,
            'mobile' => $selection['mobile'] ?? $fallback,
        ];
    }

    private function previewLink(): string
    {
        $previewLink = (string) array_get($this->arguments, key: self::ARG_PREVIEW, default: '/');

        return str_contains($previewLink, '?') ? $previewLink.'&' : $previewLink.'?';
    }

    private function prefixName(): string
    {
        return (string) array_get($this->arguments, key: self::ARG_PREFIX_NAME, default: 'theme_');
    }

    private function loadAssets(): void
    {
        app(FrontendHandler::class)->css('assets/core/theme/theme-select.css')->load();
        app(FrontendHandler::class)->js('assets/core/common/js/form.js')->load();
    }
}
