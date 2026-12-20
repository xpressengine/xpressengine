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
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Permission\Instance;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\Exceptions\UserNotFoundException;
use Xpressengine\User\Guard;
use Xpressengine\User\Models\User;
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
        $user = $this->retrieveUser($user);
        $grant = $this->getGrant($user);

        $widgetbox = $handler->find('user-profile');

        return XePresenter::make('index', compact('user', 'grant', 'widgetbox'));
    }

    /**
     * Update user profile.
     *
     * @param string $userId user id
     * @param Request $request request
     * @return RedirectResponse
     * @throws Exception
     */
    public function update($userId, Request $request)
    {
        $user = $this->retrieveUser($userId);
        abort_unless($this->getGrant($user)['modify'], 403);

        // Only the submitted body and uploaded file can change a profile.
        $profileInput = $request->isJson() ? $request->json()->all() : $request->post();
        $profileInput['profile_img_file'] = $request->file('profile_img_file');
        $validatedProfile = validator($profileInput, [
            'display_name' => 'required|string|max:255',
            'introduction' => 'nullable|string',
            'profile_img_file' => 'nullable|image',
        ])->validate();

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

    /**
     * Retrieve user
     *
     * @param string $id user id
     * @return User
     */
    protected function retrieveUser($id)
    {
        $user = $this->handler->users()->find($id);

        if ($user === null) {
            $user = $this->handler->users()->where(['display_name' => $id])->first();
        }

        if ($user === null) {
            $e = new UserNotFoundException;

            throw new HttpException(404, xe_trans('xe::userNotFound'), $e);
        }

        return $user;
    }

    /**
     * Get grant
     *
     * @param User $user user
     * @return array
     */
    protected function getGrant(User $user)
    {
        if (! Auth::check()) {
            return [
                'modify' => false,
                'manage' => false,
            ];
        }

        /** @var Guard $guard */
        $guard = Auth::guard();
        $logged = $guard->user();
        $isAdmin = $logged->isAdmin();

        return [
            'modify' => $isAdmin || $logged->getId() === $user->getId(),
            'manage' => $isAdmin || ($logged->isManager() && $logged->can('access', new Instance('settings.user.edit'))),
        ];
    }
}
