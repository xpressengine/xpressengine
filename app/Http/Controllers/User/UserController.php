<?php

/**
 * Class UserController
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
use Closure;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Psr\Container\ContainerExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Xpressengine\Config\ConfigManager;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\Exceptions\InvalidArgumentException;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;
use Xpressengine\User\EmailBroker;
use Xpressengine\User\Exceptions\CannotDeleteMainEmailOfUserException;
use Xpressengine\User\Exceptions\CannotDeleteUserHavingSuperRatingException;
use Xpressengine\User\Exceptions\DisplayNameAlreadyExistsException;
use Xpressengine\User\Exceptions\InvalidConfirmationCodeException;
use Xpressengine\User\Exceptions\InvalidDisplayNameException;
use Xpressengine\User\Exceptions\InvalidPasswordException;
use Xpressengine\User\Exceptions\PendingEmailAlreadyExistsException;
use Xpressengine\User\Exceptions\PendingEmailNotExistsException;
use Xpressengine\User\HttpUserException;
use Xpressengine\User\Models\User;
use Xpressengine\User\PasswordValidator;
use Xpressengine\User\Repositories\PendingEmailRepositoryInterface;
use Xpressengine\User\Repositories\UserAccountRepositoryInterface;
use Xpressengine\User\Repositories\UserEmailRepositoryInterface;
use Xpressengine\User\Repositories\UserGroupRepositoryInterface;
use Xpressengine\User\Repositories\UserRepository;
use Xpressengine\User\Repositories\UserRepositoryInterface;
use Xpressengine\User\UserHandler;

/**
 * Class UserController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserController extends Controller
{
    /**
     * @var UserRepository
     */
    protected $users;

    /**
     * @var UserGroupRepositoryInterface
     */
    protected $groups;

    /**
     * @var UserEmailRepositoryInterface
     */
    protected $emails;

    /**
     * @var UserHandler
     */
    protected $handler;

    /**
     * @var PendingEmailRepositoryInterface
     */
    protected $pendingMails;

    /**
     * @var UserAccountRepositoryInterface
     */
    protected $accounts;

    /**
     * UserController constructor.
     */
    public function __construct()
    {
        $this->handler = app(UserHandler::class);
        $this->users = app(UserRepositoryInterface::class);
        $this->groups = app(UserGroupRepositoryInterface::class);
        $this->emails = app(UserEmailRepositoryInterface::class);
        $this->pendingMails = app(PendingEmailRepositoryInterface::class);
        $this->accounts = app(UserAccountRepositoryInterface::class);

        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/settings');
        $this->middleware('auth');
    }

    /**
     * Show section for user setting.
     *
     * @param Request $request request
     * @param string $section section
     * @return Presentable
     */
    public function show(Request $request, $section = 'settings')
    {
        // get sections
        $menus = $this->handler->getSettingsSections();

        // get Selected section
        if (isset($menus[$section]) === false) {
            throw new NotFoundHttpException;
        }

        $menus[$section]['selected'] = true;
        $selectedSection = $menus[$section];

        // get current user
        $user = $request->user();

        $content = $selectedSection['content'];
        $selectedSection['selected'] = true;
        $tabContent = $content instanceof Closure ? $content($user) : $content;

        expose_trans('xe::validatorMin');
        expose_trans('xe::passwordIncludeNumber');
        expose_trans('xe::passwordIncludeCharacter');
        expose_trans('xe::passwordIncludeSpecialCharacter');
        expose_trans('xe::enterPasswordConfirmation');

        return XePresenter::make('index', compact('user', 'menus', 'tabContent'));
    }

    /**
     * Update display name of user.
     *
     * @param Request $request
     * @return Presentable
     * @throws Exception
     */
    public function updateDisplayName(Request $request)
    {
        $displayName = $request->input('name');
        $displayName = str_replace('  ', ' ', trim($displayName));

        XeDB::beginTransaction();

        try {
            $this->handler->update($request->user(), ['display_name' => $displayName]);
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return XePresenter::makeApi(
            [
                'type' => 'success',
                'message' => 'success',
                'displayName' => $displayName,
            ],
        );
    }

    /**
     * Validate display name of user.
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    public function validateDisplayName(Request $request)
    {
        $valid = true;
        $message = 'xe::usableDisplayName';
        $displayNameCaption = xe_trans(app(ConfigManager::class)->getVal('user.register.display_name_caption'));

        $displayName = $request->input('display_name') ?? $request->input('name');
        $displayName = trim($displayName);

        try {
            $this->handler->validateDisplayName($displayName, $request->user());
        } catch (DisplayNameAlreadyExistsException $e) {
            $valid = false;
            $message = $e->getMessage();
        } catch (InvalidDisplayNameException) {
            $valid = false;
            $message = 'xe::invalidDisplayName';
        } catch (ValidationException $exception) {
            $valid = false;
            $message = Arr::first($exception->errors()['display_name']);
        }

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans($message, ['displayName' => $displayNameCaption]),
            'displayName' => $displayName,
            'valid' => $valid,
        ]);
    }

    /**
     * Update the password of the user.
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function updatePassword(Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        // 로컬 비밀번호가 없는 계정을 고려해 현재 비밀번호는 입력된 경우에만 형식을 검증한다.
        $this->validate($request, [
            'current_password' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'password' => [
                'required',
                'confirmed',
                'xe_password',
            ],
        ]);

        $password = $request->input('password');
        $currentPassword = $request->input('current_password');
        $currentAuthPassword = $user->getAuthPassword();

        // 소셜 로그인 등 로컬 비밀번호가 없는 계정은 현재 비밀번호 검증을 건너뛴다.
        if ($currentAuthPassword !== null && $currentAuthPassword !== '') {
            if ($currentPassword === null || $currentPassword === '') {
                return XePresenter::makeApi([
                    'type' => 'success',
                    'result' => false,
                    'message' => xe_trans('xe::currentPasswordIncorrect'),
                    'target' => 'current_password',
                ]);
            }

            $credentials = [
                'id' => $user->getId(),
                'password' => $currentPassword,
            ];

            if (Auth::validate($credentials) === false) {
                return XePresenter::makeApi([
                    'type' => 'success',
                    'result' => false,
                    'message' => xe_trans('xe::currentPasswordIncorrect'),
                    'target' => 'current_password',
                ]);
            }
        }

        // 현재 비밀번호 검증을 통과한 경우에만 비밀번호 갱신을 진행한다.
        XeDB::beginTransaction();

        try {
            $this->handler->update($user, [
                'password' => $password,
            ]);

            XeDB::commit();
        } catch (InvalidPasswordException $e) {
            XeDB::rollback();

            throw new HttpException(422, $e->getMessage(), $e);
        } catch (Throwable $e) {
            XeDB::rollback();

            throw $e;
        }

        return XePresenter::makeApi([
            'type' => 'success',
            'result' => true,
            'message' => 'success',
            'target' => null,
        ]);
    }

    /**
     * Validate the password of the user.
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function validatePassword(Request $request)
    {
        try {
            $this->validate($request, ['password' => 'xe_password']);

            return XePresenter::makeApi(
                [
                    'type' => 'success',
                    'message' => 'success',
                    'valid' => true,
                ],
            );
        } catch (ValidationException) {
            return XePresenter::makeApi(
                [
                    'type' => 'success',
                    'message' => app(PasswordValidator::class)->getMessage(),
                    'valid' => false,
                ],
            );
        }
    }

    /**
     * Update user's main email address.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function updateMainMail(Request $request)
    {
        $address = $request->input('address');

        if ($request->user()->email === $address) {
            $e = new InvalidArgumentException;
            $e->setMessage(xe_trans('xe::SameAsMainEmail'));

            throw $e;
        }

        $selected = null;

        foreach ($request->user()->emails as $mail) {
            if ($mail->address === $address) {
                $selected = $mail;

                break;
            }
        }

        // 해당회원이 가진 이메일이 아닐 경우 예외처리한다.
        if ($selected === null) {
            $e = new InvalidArgumentException;
            $e->setMessage(xe_trans('xe::emailNotFound'));

            throw $e;
        }

        $request->user()->email = $address;

        XeDB::beginTransaction();

        try {
            $this->users->update($request->user());
        } catch (Exception) {
            XeDB::rollback();
        }

        XeDB::commit();

        return XePresenter::makeApi(['message' => xe_trans('xe::saved')]);
    }

    /**
     * Get emails of current user.
     *
     * @return Presentable
     */
    public function getMailList()
    {
        $user = request()->user();
        $mails = $user->mails;

        if ($mails === null) {
            $mails = $this->emails->findByUserId($user->getId());
        } else {
            $mails = array_values($mails);
        }

        return XePresenter::makeApi(['mails' => $mails]);
    }

    /**
     * Add email to a user.
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function addMail(Request $request)
    {
        $input = $request->only('address');

        $this->validate($request, ['address' => 'email|required'], [], ['address' => xe_trans('xe::email')]);

        // 이미 인증 요청중인 이메일이 있는지 확인한다.
        $useEmailConfirm = app(ConfigManager::class)->getVal('user.common.guard_forced') === true;

        if ($useEmailConfirm && $request->user()->getPendingEmail() !== null) {
            throw new PendingEmailAlreadyExistsException;
        }

        // 이미 존재하는 이메일이 있는지 확인한다.
        $this->handler->validateEmail($input['address']);

        XeDB::beginTransaction();

        try {
            $mail = $this->handler->createEmail($request->user(), $input, ! $useEmailConfirm);

            if ($useEmailConfirm) {
                app(EmailBroker::class)->sendEmailForAddingEmail($mail);
            }
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return XePresenter::makeApi(['message' => xe_trans('xe::saved')]);
    }

    /**
     * Confirm email by given code.
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function confirmMail(Request $request)
    {
        $code = $request->input('code');
        $pendingMail = $request->user()->getPendingEmail();

        if ($pendingMail === null) {
            throw new PendingEmailNotExistsException;
        }

        XeDB::beginTransaction();

        try {
            app(EmailBroker::class)->confirmEmail($pendingMail, $code);
        } catch (InvalidConfirmationCodeException $e) {
            $e = new InvalidArgumentHttpException;
            $e->setMessage(xe_trans('xe::invalidConfirmationCodeCheckAndRetry'));

            throw $e;
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return XePresenter::makeApi(['message' => xe_trans('xe::confirmed')]);
    }

    /**
     * Resend pending email.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function resendPendingMail(Request $request)
    {
        $pendingMail = $request->user()->getPendingEmail();

        if ($pendingMail === null) {
            throw new PendingEmailNotExistsException;
        }

        app(EmailBroker::class)->sendEmailForAddingEmail($pendingMail);

        return XePresenter::makeApi(['message' => xe_trans('xe::resended')]);
    }

    /**
     * Delete a email.
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function deleteMail(Request $request)
    {
        $address = $request->input('address');

        // 해당회원이 가진 이메일을 찾는다.
        $selected = null;

        $pendingEmail = $request->user()->getPendingEmail();

        if ($pendingEmail !== null && $pendingEmail->getAddress() === $address) {
            $selected = $pendingEmail;
        } else {
            foreach ($request->user()->emails as $mail) {
                if ($mail->address === $address) {
                    $selected = $mail;

                    break;
                }
            }
        }

        // 해당회원이 가진 이메일이 아닐 경우 예외처리한다.
        if ($selected === null) {
            $e = new InvalidArgumentException;
            $e->setMessage(xe_trans('xe::emailNotFound'));

            throw $e;
        }

        XeDB::beginTransaction();

        try {
            $this->handler->deleteEmail($selected);
        } catch (CannotDeleteMainEmailOfUserException $e) {
            XeDB::rollback();
            $e = new HttpUserException([], 400, $e);
            $e->setMessage('xe::cannotDeleteMainEmailOfUser');

            throw $e;
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return XePresenter::makeApi(['message' => xe_trans('xe::deleted')]);
    }

    /**
     * Delete user's pending email
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function deletePendingMail(Request $request)
    {
        return $this->deleteMail($request);
    }

    /**
     * Leave the application.
     *
     * @param Request $request request
     * @return RedirectResponse
     * @throws Exception
     */
    public function leave(Request $request)
    {
        $confirm = $request->input('confirm_leave');

        if ($confirm !== 'Y') {
            $e = new InvalidArgumentException;
            $e->setMessage(xe_trans('xe::AgreementIsRequired'));

            throw $e;
        }

        $id = $request->user()->getId();

        XeDB::beginTransaction();

        try {
            $this->handler->leave($id);
        } catch (CannotDeleteUserHavingSuperRatingException $e) {
            XeDB::rollback();
            $e = new HttpUserException([], 400, $e);
            $e->setMessage('xe::cannotLeaveHaveSuperRatingUser');

            throw $e;
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        Auth::logout();

        return redirect()->to('/');
    }

    /**
     * Show additional field for the user.
     *
     * @param string $field field id
     * @return Presentable
     */
    public function showAdditionField($field)
    {
        $fieldType = $this->additionField($field);

        $user = request()->user();
        $id = $field;

        return api_render('show-field', compact('user', 'fieldType', 'id'), compact('id'));
    }

    /**
     * Show an edit form for an additional field for the user.
     *
     * @param string $field field id
     * @return Presentable
     */
    public function editAdditionField($field)
    {
        $fieldType = $this->additionField($field);

        $user = request()->user();
        $id = $field;

        return api_render('edit-field', compact('user', 'fieldType', 'id'), ['id' => $id]);
    }

    /**
     * Update additional field for user.
     *
     * @param Request $request request
     * @param string $field field id
     * @return Presentable
     */
    public function updateAdditionField(Request $request, $field)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $fieldType = $this->additionField($field);
        $rules = $fieldType->getRules();

        // Dynamic field names must not collide with user columns or UserHandler operations.
        $rules = array_diff_key($rules, $user->filter($rules));
        unset($rules['group_id'], $rules['profile_img_file']);

        $body = $request->isJson() ? $request->json()->all() : $request->post();
        $inputs = array_intersect_key($body, $rules);
        abort_if($inputs === [], 422);

        validator($inputs, $rules)->validate();
        $this->handler->update($user, $inputs);
        $showUrl = route('user.settings.additions.show', ['field' => $field]);

        return XePresenter::makeApi(
            [
                'type' => 'success',
                'message' => 'success',
                'field' => $field,
                'showUrl' => $showUrl,
            ],
        );
    }

    private function additionField(string $field): AbstractType
    {
        $type = app(DynamicFieldHandler::class)->get('user', $field);
        if ($type === null || ! $type->isEnabled() || $type->getConfig()->get('id') !== $field) {
            throw new NotFoundHttpException;
        }

        return $type;
    }
}
