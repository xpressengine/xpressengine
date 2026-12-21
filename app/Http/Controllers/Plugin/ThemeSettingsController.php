<?php

/**
 * Class ThemeSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\Plugin;

use App\Facades\XeFrontend;
use App\Facades\XePresenter;

use App\Facades\XeTheme;

use App\Http\Controllers\Controller;

use App\Http\Requests\Plugin\CreateThemeSettingRequest;
use App\Http\Requests\Plugin\EditThemeFileRequest;
use App\Http\Requests\Plugin\InstalledListingRequest;
use App\Http\Requests\Plugin\StartThemePreviewRequest;
use App\Http\Requests\Plugin\StoreListingRequest;
use App\Http\Requests\Plugin\ThemeRequest;
use App\Http\Requests\Plugin\UpdateSiteThemeRequest;
use App\Http\Requests\Plugin\UpdateThemeFileRequest;
use Exception;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Xpressengine\Http\Request;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\Exceptions\FileAccessDeniedHttpException;
use Xpressengine\Theme\Exceptions\ThemeNotSupportedException;
use Xpressengine\Theme\Services\ThemeSettingsActionService;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\Theme\Values\ThemeInstanceName;
use Xpressengine\User\Models\User;

/**
 * Class ThemeSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeSettingsController extends Controller
{
    use LoadsStoreListing;

    /**
     * ThemeSettingsController constructor.
     */
    public function __construct()
    {
        XePresenter::setSettingsSkinTargetId('plugins');

        XeFrontend::js('assets/core/xe-ui-component/js/xe-form.js')->load();
        XeFrontend::js('assets/core/xe-ui-component/js/xe-page.js')->load();
        XeFrontend::js('assets/core/plugin/js/plugin-index.js')->after(
            [
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ],
        )->load();
    }

    /**
     * @param InstalledListingRequest $request request
     * @param PluginHandler $handler plugin handler
     *
     * @return Presentable
     */
    public function installed(InstalledListingRequest $request, PluginHandler $handler)
    {
        $field = $request->filters();

        $themes = $handler->getAllThemes(true);
        $themes = $themes->fetch($field);

        $unresolvedComponents = $handler->getUnresolvedComponents();

        return XePresenter::make('theme.installed', [
            'handler' => $handler,
            'themes' => $themes,
            'unresolvedComponents' => $unresolvedComponents,
        ]);
    }

    /**
     * @param StoreListingRequest $request request
     * @param PluginHandler $pluginHandler plugin handler
     * @param PluginProvider $pluginProvider plugin provider
     *
     * @return Presentable
     */
    public function install(StoreListingRequest $request, PluginHandler $pluginHandler, PluginProvider $pluginProvider)
    {
        $listing = $this->loadStoreListing($request, $pluginProvider, 'theme');
        XePresenter::share('pluginHandler', $pluginHandler);

        return XePresenter::make('theme.install', [
            'saleType' => $listing['saleType'],
            'themes' => $listing['paginator'],
            'themeCategories' => $listing['categories'],
            'orderTypes' => $listing['orderTypes'],
            'storeThemeCounts' => $listing['counts'],
            'storeError' => $listing['storeError'],
        ]);

    }

    /**
     * @param ThemeHandler $themeHandler theme handler
     *
     * @return Presentable
     */
    public function editSetting(ThemeHandler $themeHandler)
    {
        $selectedTheme = $themeHandler->getSiteThemeId();

        return XePresenter::make('theme.setting', ['selectedTheme' => $selectedTheme]);
    }

    /**
     * @param ThemeHandler $themeHandler theme handler
     * @param UpdateSiteThemeRequest $request request
     *
     * @return RedirectResponse
     */
    public function updateSetting(ThemeHandler $themeHandler, UpdateSiteThemeRequest $request)
    {
        $theme = [
            'desktop' => $request->validated('theme_desktop'),
            'mobile' => $request->validated('theme_mobile'),
        ];

        $themeHandler->setSiteTheme($theme);

        return Redirect::back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * @param CreateThemeSettingRequest $request request
     * @param ThemeSettingsActionService $themeSettingsActionService theme settings service
     *
     * @return RedirectResponse
     */
    public function createConfig(CreateThemeSettingRequest $request, ThemeSettingsActionService $themeSettingsActionService)
    {

        $themeComponentId = $request->validated('theme');

        $themeSettingsActionService->create($themeComponentId, (string) $request->validated('title'));

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::wasCreated'),
        ]);
    }

    /**
     * @param ThemeRequest $request request
     * @param ThemeHandler $themeHandler theme handler
     *
     * @return mixed|Presentable
     */
    public function editConfig(ThemeRequest $request, ThemeHandler $themeHandler)
    {
        // 요청의 theme 값은 ConfigManager 저장 name이 아니라 공개 theme config id다.
        $themeConfigId = (string) $request->validated('theme');
        $theme = $themeHandler->getTheme($themeConfigId);

        if (! $theme->hasSetting()) {
            throw ThemeNotSupportedException::setting();
        }

        $config = $theme->setting();
        $themeSettingHtml = $themeHandler->renderSettingTheme(
            ThemeInstanceName::normalize($themeConfigId),
        );

        XePresenter::widgetParsing(false);

        return XePresenter::make('theme.config', [
            'theme' => $theme,
            'config' => $config,
            'themeSettingHtml' => $themeSettingHtml,
        ]);
    }

    /**
     * @param ThemeRequest $request request
     * @param ThemeSettingsActionService $themeSettingsActionService theme settings service
     *
     * @return RedirectResponse
     */
    public function updateConfig(ThemeRequest $request, ThemeSettingsActionService $themeSettingsActionService)
    {

        // 요청의 theme 값은 ConfigManager 저장 name이 아니라 공개 theme config id다.
        $themeConfigId = (string) $request->validated('theme');

        $themeSettingsActionService->update($themeConfigId, $request->all());

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * @param ThemeRequest $request request
     * @param ThemeSettingsActionService $themeSettingsActionService theme settings service
     *
     * @return Presentable
     */
    public function deleteConfig(ThemeRequest $request, ThemeSettingsActionService $themeSettingsActionService)
    {

        // 요청의 theme 값은 ConfigManager 저장 name이 아니라 공개 theme config id다.
        $themeConfigId = (string) $request->validated('theme');

        $themeSettingsActionService->delete($themeConfigId);

        return XePresenter::makeApi([]);
    }

    /**
     * @param StartThemePreviewRequest $request request
     *
     * @return RedirectResponse
     */
    public function setStartPreview(StartThemePreviewRequest $request)
    {
        $themeConfigId = $request->validated('configId');

        /** @var User $user */
        $user = Auth::user();
        $array = [
            'configId' => $themeConfigId,
            'userId' => $user->getId(),
        ];

        file_put_contents(app_storage_path('theme_preview.json'), json_enc($array));

        return redirect()->to('/');
    }

    /**
     * @param Request $request request
     *
     * @return RedirectResponse
     * @noinspection PhpUnusedParameterInspection
     */
    public function setStopPreview(Request $request)
    {
        if (file_exists(app_storage_path('theme_preview.json'))) {
            File::delete(app_storage_path('theme_preview.json'));
        }

        return redirect()->back();
    }

    /**
     * @param EditThemeFileRequest $request request
     * @param ThemeHandler $themeHandler theme handler
     *
     * @return Presentable
     */
    public function edit(EditThemeFileRequest $request, ThemeHandler $themeHandler)
    {
        $themes = $themeHandler->getAllTheme();
        $blankThemeClass = app('config')->get('xe.theme.blank');
        $blankThemeId = $blankThemeClass::getId();

        if (isset($themes[$blankThemeId]) == true) {
            unset($themes[$blankThemeId]);
        }

        $themeId = $request->validated('theme');

        if ($themeId == null) {
            $themeId = Arr::first($themes)->getId();
        }

        $fileName = $request->validated('file');

        $theme = XeTheme::getTheme($themeId);

        $files = $theme->getEditFiles();

        if (blank($files)) {
            return XePresenter::make('theme.edit', [
                'themes' => $themes,
                'theme' => $theme,
                'files' => $files,
            ]);
        }

        foreach ($files as $file => &$item) {
            $filePath = realpath($item);
            $ext = last(explode('.', $file));

            if (str_contains($file, '.blade.php')) {
                $ext = 'blade.php';
            }

            $item = [
                'path' => $item,
                'ext' => $ext,
                'hasCache' => $themeHandler->hasCache($filePath),
            ];
        }

        /** @var array<string, array{path: string, ext: string, hasCache: bool}> $files */
        if ($fileName === null) {
            $fileName = key($files);
        }

        $filePath = realpath($files[$fileName]['path']);

        $editFile = [
            'fileName' => $fileName,
            'path' => $filePath,
        ];

        if ($themeHandler->hasCache($filePath)) {
            $editFile['hasCache'] = true;
            $fileContent = file_get_contents($themeHandler->getCacheFilePath($filePath));
        } else {
            $editFile['hasCache'] = false;
            $fileContent = file_get_contents($filePath);
        }

        $editFile['content'] = $fileContent;

        return XePresenter::make('theme.edit', [
            'themes' => $themes,
            'theme' => $theme,
            'files' => $files,
            'editFile' => $editFile,
        ]);
    }

    /**
     * @param UpdateThemeFileRequest $request request
     * @param ThemeHandler $themeHandler theme handler
     *
     * @return RedirectResponse
     */
    public function update(UpdateThemeFileRequest $request, ThemeHandler $themeHandler)
    {
        $themeId = $request->validated('theme');
        $fileName = $request->validated('file');
        $reset = $request->validated('reset');
        $content = $request->validated('content');

        $theme = $themeHandler->getTheme($themeId);
        $files = $theme->getEditFiles();

        $filePath = realpath($files[$fileName]);

        $cachePath = $themeHandler->getCacheFilePath($filePath);

        $cacheDir = dirname($cachePath);
        File::makeDirectory($cacheDir, 0755, true, true);

        try {
            if ($reset === 'Y') {
                File::delete($cachePath);
            } else {
                file_put_contents($cachePath, $content);
            }
        } catch (Exception) {
            throw new FileAccessDeniedHttpException;
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }
}
