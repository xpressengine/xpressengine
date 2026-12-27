<?php

/**
 * Class ThemeEntity
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Theme;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Theme\Constructs\AbstractTheme;

/**
 * Class ThemeEntity
 *
 * @method array<array-key, string> getEditFiles()
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeEntity implements Arrayable, Jsonable
{
    public function __construct(private AbstractTheme $theme)
    {
    }

    public function __call(string $method, array $arguments): mixed
    {
        return $this->theme->{$method}(...$arguments);
    }

    public function getId(): string
    {
        return (string) $this->themeComponentClass()::getId();
    }

    public function getComponentClass(): string
    {
        return $this->themeComponentClass();
    }

    public function getTitle(): mixed
    {
        return $this->themeComponentClass()::getTitle();
    }

    public function getDescription(): mixed
    {
        return $this->themeComponentClass()::getDescription();
    }

    public function getScreenshot(): mixed
    {
        return $this->themeComponentClass()::getScreenshot();
    }

    public function getSettingsURI(): ?string
    {
        $uri = $this->themeComponentClass()::getSettingsURI();

        return is_string($uri) ? $uri : null;
    }

    public function hasSetting(): bool
    {
        return (bool) $this->themeComponentClass()::hasSetting();
    }

    public function supportDesktop(): bool
    {
        return (bool) $this->themeComponentClass()::supportDesktop();
    }

    public function supportMobile(): bool
    {
        return (bool) $this->themeComponentClass()::supportMobile();
    }

    public function supportsDeviceMode(mixed $deviceMode): ?bool
    {
        return $this->themeComponentClass()::supportsDeviceMode($deviceMode);
    }

    public function getTheme(): AbstractTheme
    {
        return $this->theme;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'title' => $this->getTitle(),
            'class' => $this->getComponentClass(),
            'description' => $this->getDescription(),
            'screenshot' => $this->getScreenshot(),
        ];
    }

    public function toJson($options = 0): string
    {
        return json_encode($this->toArray(), $options) ?: '';
    }

    public function render()
    {
        return $this->getTheme()->render();
    }

    public function renderSetting(?ConfigEntity $configEntity = null): string
    {
        return (string) $this->getTheme()->renderSetting($configEntity ?? $this->setting());
    }

    public function resolveSetting(array $config): array
    {
        return $this->getTheme()->resolveSetting($config);
    }

    public function setting(): ?ConfigEntity
    {
        return $this->getTheme()->setting();
    }

    private function themeComponentClass(): string
    {
        return $this->theme::class;
    }
}
