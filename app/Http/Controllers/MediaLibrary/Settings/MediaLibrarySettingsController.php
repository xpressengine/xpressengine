<?php

/**
 * Class MediaLibrarySettingsController
 *
 * @category    MediaLibrary
 * @package     App\Http\Controllers\MediaLibrary\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\MediaLibrary\Settings;

use App\Facades\XeFrontend;
use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\MediaLibrary\UpdateMediaSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Xpressengine\MediaLibrary\MediaLibraryConfigHandler;
use Xpressengine\Presenter\Presentable;

/**
 * Class MediaLibrarySettingsController
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibrarySettingsController extends Controller
{
    public function index(): Presentable
    {
        return XePresenter::make('mediaLibrary.settings.index');
    }

    public function storeFileSetting(
        UpdateMediaSettingsRequest $request,
        MediaLibraryConfigHandler $mediaLibraryConfigHandler,
    ): RedirectResponse {
        $mediaLibraryConfigHandler->storeConfig(['file' => $request->validated()]);

        return redirect()->route('settings.mediaLibrary.index')->with(
            'alert',
            [
                'type' => 'success',
                'message' => '저장',
            ],
        );
    }

    public function storeContainerSetting(): RedirectResponse
    {
        return redirect()->route('settings.mediaLibrary.index')->with(
            'alert',
            [
                'type' => 'success',
                'message' => '저장',
            ],
        );
    }

    /**
     * @return mixed|Presentable
     */
    public function contents()
    {
        XeFrontend::js([
            'assets/vendor/jqueryui/jquery-ui.min.js',
            'assets/vendor/jQuery-File-Upload/js/jquery.iframe-transport.js',
            'assets/vendor/jQuery-File-Upload/js/jquery.fileupload.js',
        ])->load();

        XeFrontend::css([
            'assets/vendor/jqueryui/jquery-ui.min.css',
        ])->load();

        return XePresenter::make('mediaLibrary.contents');
    }
}
