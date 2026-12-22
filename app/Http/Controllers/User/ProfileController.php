<?php

/**
 * Class ProfileController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\User;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResolvesProfile;
use App\Http\Requests\User\UpdateProfileRequest;
use Exception;
use Illuminate\Http\RedirectResponse;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserImageHandler;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class ProfileController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProfileController extends Controller
{
    use ResolvesProfile;

    /**
     * @var UserHandler
     */
    protected $handler;

    /**
     * ProfileController constructor.
     */
    public function __construct()
    {
        $this->handler = app(UserHandler::class);

        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/profile');
    }

    // 기본정보 보기

    /**
     * Show profile of user.
     *
     * @param string $user user id
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @return Presentable
     */
    public function index($user, WidgetBoxHandler $handler)
    {
        $user = $this->retrieveUser($user, $this->handler);
        $grant = $this->getGrant($user);

        $widgetbox = $handler->find('user-profile');

        return XePresenter::make('index', [
            'user' => $user,
            'grant' => $grant,
            'widgetbox' => $widgetbox,
        ]);
    }

    /**
     * Update user profile.
     *
     * @param string $userId user id
     * @param UpdateProfileRequest $request request
     * @return RedirectResponse
     * @throws Exception
     */
    public function update($userId, UpdateProfileRequest $request)
    {
        $user = $request->profileUser();
        $validatedProfile = $request->validated();

        XeDB::transaction(function () use ($user, $validatedProfile) {
            if ($profileFile = $validatedProfile['profile_img_file'] ?? null) {
                $user->profile_image_id = app(UserImageHandler::class)->updateUserProfileImage($user, $profileFile);
            }
            unset($validatedProfile['profile_img_file']);
            $this->handler->update($user, $validatedProfile);
        });

        return redirect()->route('user.profile', [$user->getId()])->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }
}
