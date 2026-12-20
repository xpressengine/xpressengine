<?php

/**
 * Class SeoController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
namespace App\Http\Controllers;

use App\Facades\XeFrontend;
use App\Facades\XeMedia;
use App\Facades\XePresenter;
use App\Facades\XeSEO;
use App\Facades\XeStorage;
use Illuminate\Http\RedirectResponse;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;

/**
 * Class SeoController
 *
 * @deprecated since 3.0.2 use SettingController instead
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SeoController extends Controller
{
    /**
     * Show setting page for SEO.
     *
     * @return Presentable
     */
    public function getSetting()
    {
        $ruleName = 'seoSetting';

        XeFrontend::rule($ruleName, $this->getRules());

        return XePresenter::make('seo.setting', [
            'setting' => XeSEO::getSetting(),
            'ruleName' => $ruleName,
        ]);
    }

    /**
     * Save setting information.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function postSetting(Request $request)
    {
        $this->validate($request, $this->getRules());

        $inputs = $request->only([
            'mainTitle',
            'subTitle',
            'keywords',
            'description',
            'twitterUsername',
        ]);
        $setting = XeSEO::getSetting();
        $setting->set($inputs);

        if ($request->file('siteImage') !== null) {
            $file = XeStorage::upload($request->file('siteImage'), 'public/seo');
            $image = XeMedia::make($file);
            $setting->setSiteImage($image);
        }

        return redirect()->route('manage.seo.edit');
    }

    /**
     * Returns validation rules.
     *
     * @return array
     */
    private function getRules()
    {
        return [
            'mainTitle' => 'LangRequired',
            'keywords' => 'Required',
        ];
    }
}
