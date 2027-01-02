<?php

/**
 * Class GenericTheme
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Theme\Constructs;

use App\Facades\XeFrontend;
use App\UIObjects\Form\Form;
use function asset;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Plugin\SupportInfoTrait;

use Xpressengine\Theme\ThemeHandler;

/**
 * Class GenericTheme
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class GenericTheme extends AbstractTheme
{
    use SupportInfoTrait;

    private const string CONFIG_HEADER_HTML_KEY = '_configHeaderHtml';

    private const string CONFIG_FOOTER_HTML_KEY = '_configFooterHtml';

    private const string FRONTEND_HEADER_HANDLE = 'generic.theme.header';

    private const string FRONTEND_FOOTER_HANDLE = 'generic.theme.footer';

    protected static $path;

    protected static string $viewsDir = 'views';

    protected array $data = [];

    public static function hasSetting(): bool
    {
        return filled(static::settingDeclaration());
    }

    public static function asset(string $path, ?bool $secure = null): string
    {
        $path = static::getPath().'/assets/'.$path;
        $real = realpath($path);
        $handler = app(ThemeHandler::class);

        if (is_string($real) && $handler->hasCache($real)) {
            $path = '/'.ltrim(Str::after($handler->getCacheFilePath($real), public_path()), '/');
        }

        return asset($path, $secure);
    }

    public static function view(string $view): string
    {
        $name = self::makeViewName($view);
        view()->composer(
            $name,
            static function (View $view): void {
                $path = realpath($view->getPath());
                $handler = app(ThemeHandler::class);

                if (is_string($path) && $handler->hasCache($path)) {
                    $view->setPath($handler->getCacheFilePath($path));
                }
            },
        );

        return $name;
    }

    public function render()
    {
        $config = $this->setting() ?? $this->emptyConfigEntity();
        $theme = $_theme = static::class;
        $data = $this->data;
        $this->loadConfigHeaderHtml($config);
        $this->loadConfigFooterHtml($config);

        return app(ThemeHandler::class)->getViewFactory()->make(
            static::view($this->stringThemeInfo(
                'view',
                'theme',
            )),
            [
                'config' => $config,
                'theme' => $theme,
                '_theme' => $_theme,
                'data' => $data,
            ],
        );
    }

    public function getEditFiles(): array
    {
        $directory = base_path(static::getPath()).DIRECTORY_SEPARATOR.static::$viewsDir.DIRECTORY_SEPARATOR;
        $files = [];

        foreach ($this->arrayThemeInfo('editable') as $file) {
            $files[$file] = $directory.$file;
        }

        return $files;
    }

    public function renderSetting(?ConfigEntity $configEntity = null)
    {
        $config = $configEntity ?? $this->setting() ?? $this->emptyConfigEntity();
        $this->loadSettingAssets($this->arrayThemeInfo('setting.assets'));
        $theme = $_theme = static::class;

        if (($view = static::settingViewDeclaration()) !== null) {
            return app(ThemeHandler::class)->getViewFactory()->make(
                static::view($view),
                [
                    'config' => $config,
                    'theme' => $theme,
                    '_theme' => $_theme,
                ],
            );
        }

        if (static::settingFormSchema() !== null) {
            return (string) $this->renderSettingForm($config);
        }

        return null;
    }

    public function getData(string $key): mixed
    {
        return $this->data[$key];
    }

    public function setData(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function removeData(string $key): void
    {
        unset($this->data[$key]);
    }

    public function resolveSetting(array $config): array
    {
        return $config;
    }

    protected function init(): void
    {
        parent::init();

        if ($this->config === null || static::settingFormSchema() === null) {
            return;
        }

        try {
            $values = $this->makeSettingForm($this->config->getPureAll())->toNormalizeValues();

            foreach ($values as $key => $value) {
                $this->config->set($key, $value);
            }
        } catch (Throwable $error) {
            app(ExceptionHandler::class)->report($error);
        }
    }

    final protected function renderSettingForm(ConfigEntity $configEntity): HtmlString
    {
        try {
            return new HtmlString($this->makeSettingForm($configEntity->getPureAll())->toHtml());
        } catch (Throwable $error) {
            if (DebugConfig::isDebugEnabled()) {
                throw $error;
            }

            app(ExceptionHandler::class)->report($error);

            return new HtmlString('');
        }
    }

    protected function makeSettingForm(array $data): Form
    {
        $schema = static::settingFormSchema();

        throw_if(
            $schema === null,
            RuntimeException::class,
            'Theme setting form schema must not be null.',
        );

        return Form::make([
            'class' => static::getId(),
            'inputs' => $schema,
            'value' => $data,
        ]);
    }

    private static function makeViewName(string $view): string
    {
        return implode('.', [str_replace('/', '.', static::$path), static::$viewsDir, $view]);
    }

    private function emptyConfigEntity(): ConfigEntity
    {
        return new ConfigEntity(['vars' => []]);
    }

    private function loadSettingAssets(array $assets): void
    {
        foreach ([
            'js',
            'css',
        ] as $group) {
            foreach (is_array($assets[$group] ?? null) ? $assets[$group] : [] as $asset) {
                XeFrontend::{$group}(static::asset($asset))->load();
            }
        }
    }

    private function loadConfigHeaderHtml(ConfigEntity $configEntity): void
    {
        $key = $configEntity->get(self::CONFIG_HEADER_HTML_KEY, default: '');
        $html = $key === '' ? '' : xe_trans($key);

        if ($html !== '') {
            XeFrontend::html(self::FRONTEND_HEADER_HANDLE)
                ->content($html)
                ->appendTo('head')
                ->load();
        }
    }

    private function loadConfigFooterHtml(ConfigEntity $configEntity): void
    {
        $key = $configEntity->get(self::CONFIG_FOOTER_HTML_KEY, default: '');
        $html = $key === '' ? '' : xe_trans($key);

        if ($html !== '') {
            XeFrontend::html(self::FRONTEND_FOOTER_HANDLE)
                ->content($html)
                ->appendTo('body')
                ->load();
        }
    }

    private function stringThemeInfo(string $key, string $default): string
    {
        $value = static::info($key, $default);

        return is_string($value) ? $value : $default;
    }

    private function arrayThemeInfo(string $key): array
    {
        $value = static::info($key, []);

        return is_array($value) ? $value : [];
    }
}
