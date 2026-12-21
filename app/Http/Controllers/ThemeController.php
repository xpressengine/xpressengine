<?php

/**
 * Class ThemeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeTheme;
use App\Http\Requests\Plugin\CreateThemeSettingRequest;
use App\Http\Requests\Plugin\EditLegacyThemeFileRequest;
use App\Http\Requests\Plugin\ThemeRequest;
use App\Http\Requests\Plugin\UpdateThemeFileRequest;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use XePresenter;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\Exceptions\FileAccessDeniedHttpException;
use Xpressengine\Theme\Actions\ThemeSettingsAction;
use Xpressengine\Theme\Exceptions\ThemeNotSupportedException;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\Theme\Values\ThemeInstanceName;

/**
 * Class ThemeController
 *
 * @deprecated since 3.0.4 instead use ThemeSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeController extends Controller
{
    /**
     * Show the edit form for the theme.
     *
     * @param EditLegacyThemeFileRequest $request request
     * @param ThemeHandler $themeHandler ThemeHandler instance
     * @return Presentable
     */
    public function edit(EditLegacyThemeFileRequest $request, ThemeHandler $themeHandler)
    {
        $themeIdentifier = $request->validated('theme');
        $fileName = $request->validated('file');

        $theme = XeTheme::getTheme($themeIdentifier);

        /** @var ThemeEntity $theme */
        $files = $theme->getEditFiles();

        if (blank($files)) {
            return XePresenter::make('theme.edit', [
                'theme' => $theme,
                'files' => $files,
            ]);
        }

        if ($fileName === null) {
            $fileName = key($files);
        }

        $filePath = realpath($files[$fileName]);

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
            'theme' => $theme,
            'files' => $files,
            'editFile' => $editFile,
        ]);
    }

    /**
     * Update theme.
     *
     * @param UpdateThemeFileRequest $request request
     * @param ThemeHandler $themeHandler ThemeHandler instance
     * @return RedirectResponse
     */
    public function update(UpdateThemeFileRequest $request, ThemeHandler $themeHandler)
    {
        $themeIdentifier = $request->validated('theme');
        $fileName = $request->validated('file');
        $reset = $request->validated('reset');
        $content = $request->validated('content');

        $theme = $themeHandler->getTheme($themeIdentifier);
        $files = $theme->getEditFiles();

        $filePath = realpath($files[$fileName]);

        $themeCacheFilePath = $themeHandler->getCacheFilePath($filePath);

        $themeCacheDirectory = dirname($themeCacheFilePath);
        File::makeDirectory($themeCacheDirectory, 0755, true, true);

        try {
            if ($reset === 'Y') {
                File::delete($themeCacheFilePath);
            } else {
                file_put_contents($themeCacheFilePath, $content);
            }
        } catch (Exception) {
            throw new FileAccessDeniedHttpException;
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Create new setting for the theme.
     *
     * @param CreateThemeSettingRequest $request request
     * @param ThemeSettingsAction $settingAction setting action
     * @return RedirectResponse
     */
    public function createSetting(CreateThemeSettingRequest $request, ThemeSettingsAction $settingAction)
    {

        $themeComponentId = $request->validated('theme');

        $settingAction->create($themeComponentId, (string) $request->validated('title'));

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::wasCreated'),
        ]);
    }

    /**
     * Show the edit form for the setting.
     *
     * @param ThemeRequest $request request
     * @param ThemeHandler $themeHandler ThemeHandler instance
     * @return Presentable
     */
    public function editSetting(ThemeRequest $request, ThemeHandler $themeHandler)
    {
        // 요청의 theme 값은 ConfigManager 저장 name이 아니라 공개 theme config id다.
        $themeConfigId = (string) $request->validated('theme');
        $theme = $themeHandler->getTheme($themeConfigId);

        if (! $theme->hasSetting()) {
            throw ThemeNotSupportedException::setting();
        }

        $config = $theme->setting();
        $themeSettingHtml = $themeHandler->renderSettingTheme(ThemeInstanceName::normalize($themeConfigId));

        return XePresenter::make('theme.config', [
            'theme' => $theme,
            'config' => $config,
            'themeSettingHtml' => $themeSettingHtml,
        ]);
    }

    /**
     * Update setting.
     *
     * @param ThemeRequest $request request
     * @param ThemeSettingsAction $settingAction setting action
     * @return RedirectResponse
     */
    public function updateSetting(ThemeRequest $request, ThemeSettingsAction $settingAction)
    {

        // 요청의 theme 값은 ConfigManager 저장 name이 아니라 공개 theme config id다.
        $themeConfigId = (string) $request->validated('theme');

        $settingAction->update($themeConfigId, $request->all());

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Delete setting.
     *
     * @param ThemeRequest $request request
     * @param ThemeSettingsAction $settingAction setting action
     * @return RedirectResponse
     */
    public function deleteSetting(ThemeRequest $request, ThemeSettingsAction $settingAction)
    {

        // 요청의 theme 값은 ConfigManager 저장 name이 아니라 공개 theme config id다.
        $themeConfigId = (string) $request->validated('theme');

        $settingAction->delete($themeConfigId);

        return redirect()->route('settings.setting.theme')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::deleted'),
            ]);
    }
}
