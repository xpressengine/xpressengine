<?php

/**
 * Class RegisterController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace App\Http\Controllers\Auth;

use App\Facades\XeDB;
use App\Facades\XeFrontend;
use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ApproveEmailRequest;
use App\Http\Requests\Auth\RegisterAdditionalInfoRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\RegistrationDisplayNameRequest;
use App\Http\Requests\Auth\RegistrationEmailRequest;
use App\Http\Requests\Auth\RegistrationLoginIdRequest;
use App\Http\Requests\Auth\TermAgreementRequest;
use Exception;
use Illuminate\Auth\AuthManager;
use Illuminate\Foundation\Auth\RedirectsUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\EmailBroker;
use Xpressengine\User\Exceptions\InvalidConfirmationCodeException;
use Xpressengine\User\Models\User;
use Xpressengine\User\Repositories\RegisterTokenRepository;
use Xpressengine\User\TermsHandler;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserInterface;
use Xpressengine\User\UserRegisterHandler;

/**
 * Class RegisterController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterController extends Controller
{
    use RedirectsUsers;

    /**
     * The authentication manager.
     *
     * @var AuthManager
     */
    protected $auth;

    /**
     * @var UserHandler
     */
    protected $handler;

    /**
     * @var EmailBroker
     */
    protected $emailBroker;

    /**
     * @var TermsHandler
     */
    protected $termsHandler;

    /**
     * redirect path
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * RegisterController constructor.
     */
    public function __construct()
    {
        $this->auth = app('auth');
        $this->handler = app(UserHandler::class);
        $this->emailBroker = app(EmailBroker::class);
        $this->termsHandler = app(TermsHandler::class);

        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/auth');

        $this->middleware('auth', [
            'only' => [
                'getRegisterAddInfo',
                'postRegisterAddInfo',
            ],
        ]);

        $this->middleware('guest', [
            'except' => [
                'getLogin',
                'getLogout',
                'getConfirm',
                'getRegisterAddInfo',
                'postRegisterAddInfo',
            ],
        ]);
    }

    public function getRegister(RegisterRequest $request): Presentable
    {
        $request->session()->forget('user_agree_terms');

        // 약관을 회원정보 입력 전에 받는 경우 처리
        $agreeType = app(ConfigManager::class)->getVal(
            'user.register.term_agree_type',
            UserRegisterHandler::TERM_AGREE_WITH,
        );

        $terms = $this->termsHandler->fetchEnabled();

        $isAllRequireTermAgree = true;
        $requireTerms = $this->termsHandler->fetchRequireEnabled();

        foreach ($requireTerms as $requireTerm) {
            if ($request->has($requireTerm->id) === false) {
                $isAllRequireTermAgree = false;

                break;
            }
        }

        if (
            $agreeType === UserRegisterHandler::TERM_AGREE_PRE
            && $terms->isNotEmpty()  // 가입 정보 이전에 약관 동의 출력 여부
            && (
                $isAllRequireTermAgree === false // 필수 조건이 있는데 선택 안했을 경우
                || (
                    $requireTerms->isEmpty()
                    && $request->session()->has('pass_agree') === false
                )
            )
            // 약관에 선택 약관만 존재하는데 session에 약관 동의에 대한 데이터가 없을 경우
        ) {
            return XePresenter::make('register.agreement', ['terms' => $terms]);
        }

        return $this->getRegisterForm($request);
    }

    public function postTermAgree(TermAgreementRequest $request): RedirectResponse
    {
        $request->session()->flash('pass_agree');

        return redirect()->route('auth.register', $request->validated());
    }

    public function postRegister(RegisterRequest $request): RedirectResponse
    {
        XeDB::beginTransaction();

        try {
            $user = $this->handler->create($request->userData());
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        // 이메일 인증 후 가입 옵션을 사용 했을 때 회원가입 후 인증 메일 발송
        if ($user->status === User::STATUS_PENDING_EMAIL) {
            $this->sendApproveEmail($user);
        }

        // login
        $request->session()->forget('url.intended');

        if (app('config')->get('xe.user.registrationAutoLogin') === true) {
            $this->auth->login($user);

            switch ($user->status) {
                case User::STATUS_PENDING_ADMIN:
                    return redirect()->route('auth.pending_admin');

                case User::STATUS_PENDING_EMAIL:
                    return redirect()->route('auth.pending_email');
            }
        }

        return redirect($this->redirectPath());
    }

    public function getSendApproveEmail(RegistrationEmailRequest $request): RedirectResponse
    {
        $email = $this->handler->pendingEmails()->findByAddress($request->validated('email'));
        abort_if($email === null, 400, xe_trans('xe::msgTokenIsInvalid'));

        $user = $email->user;
        $this->handler->deleteEmail($email);

        $this->sendApproveEmail($user);

        return redirect('/')->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::msgEmailSendComplete'),
        ]);
    }

    public function postApproveEmail(ApproveEmailRequest $request, RegisterTokenRepository $tokenRepository): Presentable
    {
        $tokenId = $request->validated('token');

        if (! $token = $tokenRepository->find($tokenId)) {
            throw new HttpException(400, xe_trans('xe::msgTokenIsInvalid'));
        }

        $emailAddress = $token->email;
        $email = $this->handler->pendingEmails()->findByAddress($emailAddress);
        abort_if($email === null, 400, xe_trans('xe::msgTokenIsInvalid'));

        $code = $request->validated('code');

        XeDB::beginTransaction();

        try {
            // 이메일 승인 처리
            $this->emailBroker->approvalEmail($email, $code);

            // 회원 상태 변경
            $user = $email->user;
            $this->handler->update($user, ['status' => User::STATUS_ACTIVATED]);

            // register token 삭제
            $tokenRepository->delete($tokenId);
        } catch (InvalidConfirmationCodeException $e) {
            XeDB::rollback();

            throw new HttpException(Response::HTTP_FORBIDDEN, xe_trans('xe::invalidConfirmationCode'), $e);
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return XePresenter::make('confirm_email', ['user' => $user]);
    }

    public function getRegisterAddInfo(RegisterAdditionalInfoRequest $request): Presentable
    {
        $fields = $request->fields();
        XeFrontend::rule('add-info', $request->fieldRules($fields));
        $userData = array_merge($request->all(), $request->user()->getAttributes());

        return XePresenter::make('register.add-info', [
            'fields' => $fields,
            'userData' => $userData,
        ]);
    }

    public function postRegisterAddInfo(RegisterAdditionalInfoRequest $request): RedirectResponse
    {
        $this->handler->update($request->user(), $request->validated());

        return redirect($this->redirectPath());
    }

    public function validateEmail(RegistrationEmailRequest $request): Presentable
    {
        $error = $request->availabilityError();

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans($error ?? 'xe::usableEmailAddress'),
            'email' => trim($request->validated('email')),
            'valid' => $error === null,
        ]);
    }

    public function validateDisplayName(RegistrationDisplayNameRequest $request): Presentable
    {
        $error = $request->availabilityError();
        $caption = app(ConfigManager::class)->getVal('user.register.display_name_caption');

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans($error ?? 'xe::usableDisplayName', ['displayName' => xe_trans($caption)]),
            'displayName' => trim($request->validated('display_name')),
            'valid' => $error === null,
        ]);
    }

    public function validateLoginId(RegistrationLoginIdRequest $request): Presentable
    {
        $error = $request->availabilityError();

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans($error ?? 'xe::usableLoginId'),
            'login_id' => trim($request->validated('login_id')),
            'valid' => $error === null,
        ]);
    }

    protected function getRegisterForm(RegisterRequest $request): Presentable
    {
        $config = app(ConfigManager::class)->get('user.register');
        $parts = $request->parts($config);

        $rules = $parts->map(function ($part) {
            return $part->rules();
        })->collapse()->all();

        XeFrontend::rule('join', $rules);

        $userAgreeTerms = [];
        $enableTerms = $this->termsHandler->fetchEnabled();

        foreach ($enableTerms as $enableTerm) {
            if ($request->has($enableTerm->id) === true) {
                $userAgreeTerms[] = $enableTerm->id;
            }
        }

        if (filled($userAgreeTerms)) {
            $request->session()->put('user_agree_terms', $userAgreeTerms);
        }

        expose_trans('xe::passwordIncludeNumber');
        expose_trans('xe::passwordIncludeCharacter');
        expose_trans('xe::passwordIncludeSpecialCharacter');

        return XePresenter::make('register.create', [
            'config' => $config,
            'parts' => $parts,
        ]);
    }

    /**
     * 회원가입 인증 메일 발송
     *
     * @param  UserInterface  $user  userItem
     *
     * @return void
     */
    protected function sendApproveEmail(UserInterface $user)
    {
        $tokenRepository = app(RegisterTokenRepository::class);

        $mail = $this->handler->createEmail($user, ['address' => $user->email], false);

        $token = $tokenRepository->create('register', [
            'email' => $user->email,
            'user_id' => $user->id,
        ]);

        $this->emailBroker->sendEmailForRegisterApprove($mail, $token);
    }
}
