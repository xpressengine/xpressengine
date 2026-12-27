<?php

/**
 * Class SettingController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\User\Settings;

use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use App\Http\Sections\ToggleMenuSection;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Skin\HttpSections\SkinSection;

/**
 * Class SettingController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingController extends Controller
{
    /**
     * edit Skin setting
     *
     * @return Presentable
     *
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    public function editSkin()
    {
        $authSkinSection = SkinSection::make('user/auth');

        $settingsSkinSection = SkinSection::make('user/settings');

        $profileSkinSection = SkinSection::make('user/profile');

        return XePresenter::make(
            'user.settings.setting.skin',
            [
                'authSkinSection' => $authSkinSection,
                'settingsSkinSection' => $settingsSkinSection,
                'profileSkinSection' => $profileSkinSection,
            ],
        );
    }

    /**
     * edit ToggleMenu setting
     *
     * @return Presentable
     */
    public function editToggleMenu()
    {
        $toggleMenuSection = new ToggleMenuSection('user');

        return XePresenter::make(
            'user.settings.setting.usermenu',
            ['toggleMenuSection' => $toggleMenuSection],
        );
    }
}
