<?php

/**
 * Class UserController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\User\Settings;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Settings\AddMailRequest;
use App\Http\Requests\User\Settings\ConfirmMailRequest;
use App\Http\Requests\User\Settings\DeleteMailRequest;
use App\Http\Requests\User\Settings\DeleteUsersRequest;
use App\Http\Requests\User\Settings\MailListRequest;
use App\Http\Requests\User\Settings\StoreUserRequest;
use App\Http\Requests\User\Settings\UpdateUserRequest;
use App\Http\Requests\User\Settings\UserListRequest;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\HttpException;
use XeSite;
use Xpressengine\Config\ConfigManager;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Http\Request;
use Xpressengine\Permission\Instance;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;
use Xpressengine\User\Exceptions\EmailAlreadyExistsException;
use Xpressengine\User\Exceptions\EmailNotFoundException;
use Xpressengine\User\Models\User;
use Xpressengine\User\Models\UserGroup;
use Xpressengine\User\Rating;
use Xpressengine\User\Repositories\UserRepository;
use Xpressengine\User\UserException;
use Xpressengine\User\UserHandler;

/**
 * Class UserController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserController extends Controller
{
    public function __construct(private readonly UserHandler $handler)
    {
    }

    /**
     * Show user list
     *
     * @return Presentable|Response
     *
     * @throws InvalidArgumentException
     */
    public function index(UserListRequest $request)
    {
        $allowedFields = ['email', 'display_name', 'login_id'];
        $field = $request->query('keyfield');
        abort_unless($field === null || is_string($field), 422);
        $fields = $field === null || $field === '' ? $allowedFields : explode(',', $field);
        abort_if(array_diff($fields, $allowedFields) !== [], 422);
        $fields = array_intersect($allowedFields, $fields);

        if ($request->dateErrors() !== []) {
            return new Response($this->userListView($request), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $query = $this->handler->users()->query();
        $allUserCount = $query->count();

        if ($startDate = $request->query('startDate')) {
            $query = $query->where('created_at', '>=', $startDate.' 00:00:00');
        }

        if ($endDate = $request->query('endDate')) {
            $query = $query->where('created_at', '<=', $endDate.' 23:59:59');
        }

        // resolve group
        if ($group = $request->query('group')) {
            $query = $query->whereHas(
                'groups',
                function (Builder $q) use ($group) {
                    $q->where('group_id', $group);
                },
            );
        }

        // resolve status
        if ($status = $request->query('status')) {
            $query = $query->where('status', $status);
        }

        // resolve rating
        if ($rating = $request->query('rating')) {
            $query = $query->where('rating', $rating);
        }

        // resolve search keyword
        // keyfield가 지정되지 않을 경우 email, display_name, login_id를 대상으로 검색함
        if ($keyword = trim($request->query('keyword'))) {
            $query = $query->where(
                function (Builder $q) use ($fields, $keyword) {
                    foreach ($fields as $searchField) {
                        $q->orWhere($searchField, 'like', '%'.$keyword.'%');
                    }
                },
            );
        }

        $users = $query->orderBy('created_at', 'desc')->paginate()->appends($request->query());

        return $this->userListView($request, $users, $allUserCount);
    }

    /**
     * Show user creation page.
     *
     * @return Presentable
     */
    public function create()
    {
        $delegated = $this->isDelegatedEditor();
        $ratings = $delegated ? [Rating::USER] : Rating::getUsableAll();
        $ratingNames = [
            Rating::USER => xe_trans('xe::userRatingNormal'),
            Rating::MANAGER => xe_trans('xe::userRatingManager'),
            Rating::SUPER => xe_trans('xe::userRatingAdministrator'),
        ];

        foreach ($ratings as $key => $rating) {
            $ratings[$key] = [
                'value' => $rating,
                'text' => $ratingNames[$rating],
            ];
        }

        $groups = $delegated ? [] : $this->memberFormGroups();
        $status = $this->getUserStatus();

        // dynamic field
        $dynamicField = app(DynamicFieldHandler::class);
        $fieldTypes = $dynamicField->gets('user');

        return XePresenter::make('user.settings.user.create', [
            'ratings' => $ratings,
            'groups' => $groups,
            'status' => $status,
            'fieldTypes' => $fieldTypes,
        ]);
    }

    /**
     * Store user.
     *
     * @return RedirectResponse
     *
     * @throws Exception
     */
    public function store(StoreUserRequest $request)
    {
        $userData = $request->userData();
        $delegated = $this->isDelegatedEditor();

        if ($delegated) {
            $this->checkDelegatedFields($userData);
            unset($userData['group_id']);
        }
        $userData['emailConfirmed'] = 1;

        XeDB::beginTransaction();

        try {
            $user = $this->handler->create($userData);
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }
        XeDB::commit();

        $redirect = $delegated && Gate::denies('access', new Instance('settings.user.list'))
            ? redirect()->route('settings.user.edit', $user->getId())
            : redirect()->route('settings.user.index');

        return $redirect->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Show user editing page.
     *
     * @param string $id identifier
     *
     * @return Presentable
     *
     * @throws InvalidArgumentHttpException
     */
    public function edit($id)
    {
        $userBuilder = $this->handler->users()->with('groups', 'emails', 'accounts');

        $dynamicField = app(DynamicFieldHandler::class);
        $fieldTypes = $dynamicField->gets('user');

        foreach ($fieldTypes as $field) {
            $originUseValue = $field->getConfig()->get('use');
            $field->getConfig()->set('use', true);
            $field->join($userBuilder->getQuery());

            $field->getConfig()->set('use', $originUseValue);
        }

        $user = $userBuilder->find($id);

        if ($user === null) {
            $e = new InvalidArgumentHttpException;
            $e->setMessage(xe_trans('xe::userNotFound'));

            throw $e;
        }

        $delegated = $this->isDelegatedEditor();

        if ($delegated && $user->getRating() !== Rating::USER) {
            throw new AccessDeniedHttpException;
        }

        $ratings = $delegated ? [Rating::USER] : Rating::getUsableAll();
        $ratingNames = [
            Rating::USER => xe_trans('xe::userRatingNormal'),
            Rating::MANAGER => xe_trans('xe::userRatingManager'),
            Rating::SUPER => xe_trans('xe::userRatingAdministrator'),
        ];

        foreach ($ratings as $key => $rating) {
            $ratings[$key] = [
                'value' => $rating,
                'text' => $ratingNames[$rating],
            ];

            if ($rating === $user->rating) {
                $ratings[$key]['selected'] = 'selected';
            }
        }

        $groups = $delegated ? [] : $this->memberFormGroups($user);

        $status = $this->getUserStatus();
        $status[$user->status]['selected'] = 'selected';

        // profileImage config
        $profileImgSize = config('xe.user.profileImage.size');

        return XePresenter::make(
            'user.settings.user.edit',
            [
                'user' => $user,
                'ratings' => $ratings,
                'groups' => $groups,
                'status' => $status,
                'fieldTypes' => $fieldTypes,
                'profileImgSize' => $profileImgSize,
            ],
        );
    }

    /**
     * Update user.
     *
     * @return RedirectResponse
     *
     * @throws Exception
     */
    public function update(UpdateUserRequest $request)
    {
        $user = $request->targetUser();
        $delegated = $this->isDelegatedEditor();

        if ($delegated && $user->getRating() !== Rating::USER) {
            throw new AccessDeniedHttpException;
        }

        if (
            $user->isAdmin()
            && (
                $request->status() === User::STATUS_DENIED
                || $request->rating() !== Rating::SUPER
            )
        ) {
            $activeSuperUserCount = $this->handler->users()
                ->where('rating', Rating::SUPER)
                ->where('status', User::STATUS_ACTIVATED)
                ->count();

            if ($activeSuperUserCount === 1) {
                throw new HttpException(422, xe_trans('xe::msgUnableToChangeStatusForSuperUser'));
            }
        }

        $userData = $request->userData();

        if (array_get($userData, 'profile_img_file') === '__delete_file__') {
            $userData['profile_img_file'] = false;
        }

        if ($delegated) {
            $this->checkDelegatedFields($userData);
            unset($userData['group_id']);
        } else {
            $userData['group_id'] = $request->groupIds();
        }

        XeDB::beginTransaction();

        try {
            $this->checkMemberTargets([$user->getId()], forUpdate: true);
            $this->handler->update($user, $userData);
        } catch (UserException $e) {
            XeDB::rollback();

            throw new HttpException(400, $e->getMessage());
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }
        XeDB::commit();

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Response user's email list.
     *
     * @return Presentable
     */
    public function getMailList(MailListRequest $request)
    {
        $id = $request->userId();
        $this->checkMemberTargets([$id]);

        $mails = $this->handler->emails()->where(['user_id' => (string) $id])->get();

        return XePresenter::makeApi(['mails' => $mails]);
    }

    /**
     * Add email.
     *
     * @return Presentable
     *
     * @throws Exception
     */
    public function postAddMail(AddMailRequest $request)
    {
        $userId = $request->userId();
        $address = $request->address();

        try {
            $this->handler->validateEmail($address);
        } catch (EmailAlreadyExistsException $e) {
            throw new HttpException(400, xe_trans('xe::emailAlreadyExists'), $e);
        }

        XeDB::beginTransaction();

        try {
            $this->checkMemberTargets([$userId], forUpdate: true);
            $user = $this->handler->users()->find((string) $userId);
            $data = [
                'user_id' => $user->id,
                'address' => $address,
            ];
            $email = $this->handler->createEmail($user, $data);
        } catch (Exception $e) {
            XeDB::rollBack();

            throw $e;
        }
        XeDB::commit();

        return XePresenter::makeApi(['mail' => $email]);
    }

    /**
     * Confirm email
     *
     * @return Presentable
     *
     * @throws Exception
     */
    public function postConfirmMail(ConfirmMailRequest $request)
    {
        $pendingEmail = $this->handler->pendingEmails()->find($request->pendingEmailId());

        if ($pendingEmail === null) {
            $e = new InvalidArgumentHttpException;
            $e->setMessage(xe_trans('xe::EmailNotExistOrAlreadyConfirmed'));

            throw $e;
        }

        $user = $pendingEmail->user;
        $address = $pendingEmail->address;

        XeDB::beginTransaction();

        try {
            $this->checkMemberTargets([$pendingEmail->user_id], forUpdate: true);
            // create email
            $email = $this->handler->createEmail($user, ['address' => $address]);

            // remove pending email
            $this->handler->deleteEmail($pendingEmail);
        } catch (Exception $e) {
            XeDB::rollBack();

            throw $e;
        }
        XeDB::commit();

        return XePresenter::makeApi(['mail' => $email]);
    }

    /**
     * Delete a mail.
     *
     * @return Presentable
     *
     * @throws Exception
     */
    public function postDeleteMail(DeleteMailRequest $request)
    {
        $address = $request->address();

        $mail = $this->handler->emails()->findByAddress($address);

        if ($mail === null) {
            throw new EmailNotFoundException;
        }

        XeDB::beginTransaction();

        try {
            $this->checkMemberTargets([$mail->user_id], forUpdate: true);
            $this->handler->deleteEmail($mail);
        } catch (Exception $e) {
            XeDB::rollBack();

            throw $e;
        }
        XeDB::commit();

        return XePresenter::makeApi([
            'type' => 'success',
            'address' => $address,
        ]);
    }

    /**
     * Show confirm for delete a user.
     *
     * @return Presentable
     */
    public function deletePage(Request $request)
    {
        $userIds = $request->query('userIds');

        $userIds = explode(',', $userIds);
        $this->checkMemberTargets($userIds);

        $users = $this->handler->users()->whereIn(
            'id',
            $userIds,
        )->where(
            'rating',
            '<>',
            Rating::SUPER,
        )->get();

        return api_render('user.settings.user.delete', ['users' => $users]);
    }

    /**
     * Delete a user.
     *
     * @return RedirectResponse
     *
     * @throws Exception
     */
    public function destroy(DeleteUsersRequest $request)
    {
        $userIds = $request->userIds();

        XeDB::beginTransaction();

        try {
            $userIds = array_map(strval(...), $userIds);
            $this->checkMemberTargets($userIds, forUpdate: true);
            $this->handler->leave($userIds);
        } catch (Exception $e) {
            XeDB::rollBack();

            throw $e;
        }
        XeDB::commit();

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::deleted'),
        ]);
    }

    /**
     * Search user.
     *
     * @param string|null $keyword keyword
     *
     * @return Presentable
     *
     * @throws InvalidArgumentException
     */
    public function search($keyword = null)
    {
        /** @var UserRepository $users */
        $users = $this->handler->users();

        if ($keyword === null) {
            return XePresenter::makeApi([]);
        }

        $matchedUserList = $users->query()->where('display_name', 'like', '%'.$keyword.'%')
            ->paginate(null, [
                'id',
                'display_name',
                'email',
            ])->items();

        return XePresenter::makeApi($matchedUserList);
    }

    /**
     * get user status list
     *
     * @return array
     */
    protected function getUserStatus()
    {
        return [
            User::STATUS_ACTIVATED => [
                'value' => User::STATUS_ACTIVATED,
                'text' => xe_trans('xe::permitted'),
            ],
            User::STATUS_DENIED => [
                'value' => User::STATUS_DENIED,
                'text' => xe_trans('xe::rejected'),
            ],
            User::STATUS_PENDING_ADMIN => [
                'value' => User::STATUS_PENDING_ADMIN,
                'text' => xe_trans('xe::pending_admin'),
            ],
            User::STATUS_PENDING_EMAIL => [
                'value' => User::STATUS_PENDING_EMAIL,
                'text' => xe_trans('xe::pending_email'),
            ],
        ];
    }

    /**
     * Get group information
     *
     * @param iterable<UserGroup> $groupList groups
     *
     * @return array
     */
    protected function getGroupInfo($groupList)
    {
        $groups = [];

        foreach ($groupList as $group) {
            $groups[$group->id] = [
                'value' => $group->id,
                'text' => e($group->name.($group->description ? ' — '.$group->description : '').' (#'.$group->id.')'),
            ];
        }

        return $groups;
    }

    /**
     * @param LengthAwarePaginator<int, User>|null $users
     */
    private function userListView(
        UserListRequest $request,
        ?LengthAwarePaginator $users = null,
        ?int $allUserCount = null,
    ): Presentable {
        $groups = $this->handler->groups()->query()->where('site_key', XeSite::getCurrentSiteKey())->get();

        // get all ratings
        $ratings = Rating::getUsableAll();

        $ratingNames = [
            Rating::USER => xe_trans('xe::userRatingNormal'),
            Rating::MANAGER => xe_trans('xe::userRatingManager'),
            Rating::SUPER => xe_trans('xe::userRatingAdministrator'),
        ];

        foreach ($ratings as $key => $rating) {
            $ratings[$key] = [
                'value' => $rating,
                'text' => $ratingNames[$rating],
            ];
        }

        $group = $request->query('group');
        $selectedGroup = null;

        if ($group !== null) {
            $selectedGroup = $this->handler->groups()->find($group);
        }

        $config = app(ConfigManager::class)->get('user.register');

        return XePresenter::make(
            'user.settings.user.index',
            [
                'users' => $users,
                'dateErrors' => $request->dateErrors(),
                'groups' => $groups,
                'selectedGroup' => $selectedGroup,
                'allUserCount' => $allUserCount,
                'ratings' => $ratings,
                'config' => $config,
            ],
        );
    }

    private function isDelegatedEditor(): bool
    {
        $actor = auth()->guard()->user();

        if (! $actor instanceof User || ! $actor->isManager()) {
            throw new AccessDeniedHttpException;
        }

        return ! $actor->isAdmin();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function checkDelegatedFields(#[SensitiveParameter] array $data): void
    {
        // Group membership can itself grant administrative permissions.
        if (($data['rating'] ?? Rating::USER) !== Rating::USER || ! empty($data['group_id']) || isset($data['account'])) {
            throw new AccessDeniedHttpException;
        }
    }

    /**
     * @param array<array-key, mixed> $ids
     */
    private function checkMemberTargets(array $ids, bool $forUpdate = false): void
    {
        if (! $this->isDelegatedEditor()) {
            return;
        }

        $keys = [];

        foreach ($ids as $id) {
            if (! is_string($id) && ! is_int($id)) {
                throw new AccessDeniedHttpException;
            }
            $keys[(string) $id] = (string) $id;
        }

        // Check the complete batch under the same locks as the write.
        $query = $this->handler->users()->query()->whereIn('id', $keys)->orderBy('id');

        if ($forUpdate) {
            $query->lockForUpdate();
        }
        $ratings = $query->pluck('rating');

        if ($ratings->count() !== count($keys) || ! $ratings->every(static fn ($role) => $role === Rating::USER)) {
            throw new AccessDeniedHttpException;
        }
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function memberFormGroups(?User $user = null): array
    {
        $groupList = $this->handler->groups()->query()->where('site_key', XeSite::getCurrentSiteKey())->get();
        $groups = $this->getGroupInfo($groupList);

        foreach ($user->groups ?? [] as $group) {
            $groups[$group->id]['checked'] = 'checked';
        }

        return $groups;
    }
}
