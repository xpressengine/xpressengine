<?php

/**
 * Class UserController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\User;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\AddMailRequest;
use App\Http\Requests\User\ConfirmMailRequest;
use App\Http\Requests\User\LeaveRequest;
use App\Http\Requests\User\MailAddressRequest;
use App\Http\Requests\User\ResolvesAdditionField;
use App\Http\Requests\User\ShowSettingsRequest;
use App\Http\Requests\User\UpdateAdditionFieldRequest;
use App\Http\Requests\User\UpdateDisplayNameRequest;
use App\Http\Requests\User\UpdatePasswordRequest;
use App\Http\Requests\User\ValidateDisplayNameRequest;
use App\Http\Requests\User\ValidatePasswordRequest;
use Closure;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\Exceptions\InvalidArgumentException;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;
use Xpressengine\User\EmailBroker;
use Xpressengine\User\Exceptions\CannotDeleteMainEmailOfUserException;
use Xpressengine\User\Exceptions\CannotDeleteUserHavingSuperRatingException;
use Xpressengine\User\Exceptions\InvalidConfirmationCodeException;
use Xpressengine\User\Exceptions\InvalidPasswordException;
use Xpressengine\User\Exceptions\PendingEmailAlreadyExistsException;
use Xpressengine\User\Exceptions\PendingEmailNotExistsException;
use Xpressengine\User\HttpUserException;
use Xpressengine\User\Models\User;
use Xpressengine\User\PasswordValidator;
use Xpressengine\User\Repositories\UserEmailRepositoryInterface;
use Xpressengine\User\Repositories\UserRepositoryInterface;
use Xpressengine\User\UserHandler;

/**
 * Class UserController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserController extends Controller
{
    use ResolvesAdditionField;

    private readonly UserRepositoryInterface $users;

    public function __construct(
        private readonly UserHandler $handler,
        UserRepositoryInterface $users,
        private readonly UserEmailRepositoryInterface $emails,
        private readonly ConfigManager $configManager,
        private readonly PasswordValidator $passwordValidator,
        private readonly EmailBroker $emailBroker,
    ) {
        $this->users = $users;
        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/settings');
        $this->middleware('auth');
    }

    /**
     * Show section for user setting.
     *
     * @param string $section section
     *
     * @return Presentable
     */
    public function show(ShowSettingsRequest $request, $section = 'settings')
    {
        $menus = $request->sections;

        $menus[$section]['selected'] = true;
        $selectedSection = $menus[$section];

        $user = $request->user();
        $content = $selectedSection['content'];
        $tabContent = $content instanceof Closure ? $content($user) : $content;

        expose_trans('xe::validatorMin');
        expose_trans('xe::passwordIncludeNumber');
        expose_trans('xe::passwordIncludeCharacter');
        expose_trans('xe::passwordIncludeSpecialCharacter');
        expose_trans('xe::enterPasswordConfirmation');

        return XePresenter::make('index', [
            'user' => $user,
            'menus' => $menus,
            'tabContent' => $tabContent,
        ]);
    }

    /**
     * Update display name of user.
     *
     * @return Presentable
     *
     * @throws Exception
     */
    public function updateDisplayName(UpdateDisplayNameRequest $request)
    {
        $displayName = $request->displayName();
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
     * @return Presentable
     *
     * @throws Exception
     */
    public function validateDisplayName(ValidateDisplayNameRequest $request)
    {
        $error = $request->availabilityError($this->handler);
        $displayNameCaption = xe_trans($this->configManager->getVal('user.register.display_name_caption'));

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans(
                $error ?? 'xe::usableDisplayName',
                ['displayName' => $displayNameCaption],
            ),
            'displayName' => $request->displayName(),
            'valid' => $error === null,
        ]);
    }

    /**
     * Update the password of the user.
     *
     * @return Presentable
     *
     * @throws Throwable
     */
    public function updatePassword(UpdatePasswordRequest $request)
    {
        /** @var User $user */
        $user = $request->user();

        $password = $request->password();
        $currentPassword = $request->currentPassword();
        $currentAuthPassword = $user->getAuthPassword();

        // 소셜 로그인 등 로컬 비밀번호가 없는 계정은 현재 비밀번호 검증을 건너뛴다.
        if (! in_array($currentAuthPassword, [null, ''], true)) {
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

            if (Auth::guard()->validate($credentials) === false) {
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
     * @return Presentable
     *
     * @throws Exception
     */
    public function validatePassword(ValidatePasswordRequest $request)
    {
        $valid = $request->isValid();

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => $valid ? 'success' : $this->passwordValidator->getMessage(),
            'valid' => $valid,
        ]);
    }

    /**
     * Update user's main email address.
     *
     * @return Presentable
     *
     * @throws InvalidArgumentException
     */
    public function updateMainMail(MailAddressRequest $request)
    {
        $address = $request->address();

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
    public function getMailList(Request $request)
    {
        $user = $request->user();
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
     * @return Presentable
     *
     * @throws Exception
     */
    public function addMail(AddMailRequest $request)
    {
        $input = $request->validated();

        // 이미 인증 요청중인 이메일이 있는지 확인한다.
        $useEmailConfirm = $this->configManager->getVal('user.common.guard_forced') === true;

        if ($useEmailConfirm && $request->user()->getPendingEmail() !== null) {
            throw new PendingEmailAlreadyExistsException;
        }

        // 이미 존재하는 이메일이 있는지 확인한다.
        $this->handler->validateEmail($input['address']);

        XeDB::beginTransaction();

        try {
            $mail = $this->handler->createEmail($request->user(), $input, ! $useEmailConfirm);

            if ($useEmailConfirm) {
                $this->emailBroker->sendEmailForAddingEmail($mail);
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
     * @return Presentable
     *
     * @throws Exception
     */
    public function confirmMail(ConfirmMailRequest $request)
    {
        $code = $request->code();
        $pendingMail = $request->user()->getPendingEmail();

        if ($pendingMail === null) {
            throw new PendingEmailNotExistsException;
        }

        XeDB::beginTransaction();

        try {
            $this->emailBroker->confirmEmail($pendingMail, $code);
        } catch (InvalidConfirmationCodeException) {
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
     * @return Presentable
     *
     * @throws PendingEmailNotExistsException
     */
    public function resendPendingMail(Request $request)
    {
        $pendingMail = $request->user()->getPendingEmail();

        if ($pendingMail === null) {
            throw new PendingEmailNotExistsException;
        }

        $this->emailBroker->sendEmailForAddingEmail($pendingMail);

        return XePresenter::makeApi(['message' => xe_trans('xe::resended')]);
    }

    /**
     * Delete a email.
     *
     * @return Presentable
     *
     * @throws Exception
     */
    public function deleteMail(MailAddressRequest $request)
    {
        $address = $request->address();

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
     * @return Presentable
     *
     * @throws Exception
     */
    public function deletePendingMail(MailAddressRequest $request)
    {
        return $this->deleteMail($request);
    }

    /**
     * Leave the application.
     *
     * @return RedirectResponse
     *
     * @throws Exception
     */
    public function leave(LeaveRequest $request)
    {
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
     *
     * @return Presentable
     *
     * @throws NotFoundHttpException
     */
    public function showAdditionField(Request $request, $field)
    {
        $fieldType = $this->additionField($field);

        $user = $request->user();
        $id = $field;

        return api_render('show-field', [
            'user' => $user,
            'fieldType' => $fieldType,
            'id' => $id,
        ], ['id' => $id]);
    }

    /**
     * Show an edit form for an additional field for the user.
     *
     * @param string $field field id
     *
     * @return Presentable
     *
     * @throws NotFoundHttpException
     */
    public function editAdditionField(Request $request, $field)
    {
        $fieldType = $this->additionField($field);

        $user = $request->user();
        $id = $field;

        return api_render('edit-field', [
            'user' => $user,
            'fieldType' => $fieldType,
            'id' => $id,
        ], ['id' => $id]);
    }

    /**
     * Update additional field for user.
     *
     * @param string $field field id
     *
     * @return Presentable
     */
    public function updateAdditionField(UpdateAdditionFieldRequest $request, $field)
    {
        $this->handler->update($request->user(), $request->validated());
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
}
