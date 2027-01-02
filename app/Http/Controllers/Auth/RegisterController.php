<?php

/**
 * Class RegisterController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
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
use InvalidArgumentException;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterController extends Controller
{
    use RedirectsUsers;

    /**
     * redirect path
     *
     * @var string
     */
    protected $redirectTo = '/';

    public function __construct(
        private readonly AuthManager $auth,
        private readonly UserHandler $handler,
        private readonly EmailBroker $emailBroker,
        private readonly TermsHandler $termsHandler,
    ) {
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
                'postApproveEmail',
                'getRegisterAddInfo',
                'postRegisterAddInfo',
            ],
        ]);
    }

    public function getRegister(RegisterRequest $request): Presentable
    {
        if (! $request->session()->pull('pass_agree')) {
            $request->session()->forget('user_agree_terms');
        }

        // 약관을 회원정보 입력 전에 받는 경우 처리
        $agreeType = app(ConfigManager::class)->getVal(
            'user.register.term_agree_type',
            UserRegisterHandler::TERM_AGREE_WITH,
        );

        $terms = $this->termsHandler->fetchEnabled();

        if (
            $agreeType === UserRegisterHandler::TERM_AGREE_PRE
            && $terms->isNotEmpty()
            && ! $request->session()->has('user_agree_terms')
        ) {
            return XePresenter::make('register.agreement', ['terms' => $terms]);
        }

        return $this->getRegisterForm($request);
    }

    public function postTermAgree(TermAgreementRequest $request): RedirectResponse
    {
        $request->session()->put('user_agree_terms', array_keys($request->safe()->except('agree')));
        $request->session()->flash('pass_agree', true);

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
            switch ($user->status) {
                case User::STATUS_ACTIVATED:
                    $this->auth->login($user);

                    break;

                case User::STATUS_PENDING_ADMIN:
                    return redirect()->route('auth.pending_admin')->with('pending_admin', true);

                case User::STATUS_PENDING_EMAIL:
                    return redirect()->route('auth.pending_email')->with('pending_email', $user->email);
            }
        }

        return redirect($this->redirectPath());
    }

    public function getSendApproveEmail(RegistrationEmailRequest $request): RedirectResponse
    {
        $user = $this->handler->users()
            ->query()
            ->where('email', $request->email())
            ->where('status', User::STATUS_PENDING_EMAIL)
            ->first();

        if (! $user instanceof User) {
            return redirect('/')->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::userNotFound'),
            ]);
        }

        $this->handler->pendingEmails()->deleteByUserIds($user->getId());
        $this->sendApproveEmail($user);

        return redirect('/')->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::msgEmailSendComplete'),
        ]);
    }

    public function postApproveEmail(
        ApproveEmailRequest $request,
        RegisterTokenRepository $tokenRepository,
    ): Presentable {
        $tokenId = $request->token();

        if (! $token = $tokenRepository->find($tokenId)) {
            throw new HttpException(400, xe_trans('xe::msgTokenIsInvalid'));
        }

        $code = $request->code();
        XeDB::beginTransaction();

        try {
            $user = User::query()->whereKey($token->value('user_id'))->lockForUpdate()->first();

            if ($user === null || $user->status !== User::STATUS_PENDING_EMAIL) {
                throw new HttpException(Response::HTTP_FORBIDDEN, xe_trans('xe::invalidConfirmationCode'));
            }

            $email = $this->handler->pendingEmails()->findByConfirmationCode($user->getId(), $code);

            if ($email === null || $email->getAddress() !== $token->value('email')) {
                throw new HttpException(Response::HTTP_FORBIDDEN, xe_trans('xe::invalidConfirmationCode'));
            }

            $this->emailBroker->approvalEmail($email, $code);
            $this->handler->update($user, ['status' => User::STATUS_ACTIVATED]);
        } catch (InvalidConfirmationCodeException $e) {
            XeDB::rollback();

            throw new HttpException(
                Response::HTTP_FORBIDDEN,
                xe_trans('xe::invalidConfirmationCode'),
                $e,
            );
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
        $rules = $request->fieldRules($fields);
        XeFrontend::rule('add-info', $rules);
        $userData = array_intersect_key($request->user()->getAttributes(), $rules)
            + array_intersect_key($request->all(), $rules);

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
            'email' => trim($request->email()),
            'valid' => $error === null,
        ]);
    }

    public function validateDisplayName(RegistrationDisplayNameRequest $request): Presentable
    {
        $error = $request->availabilityError();
        $caption = app(ConfigManager::class)->getVal('user.register.display_name_caption');

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans(
                $error ?? 'xe::usableDisplayName',
                ['displayName' => xe_trans($caption)],
            ),
            'displayName' => trim($request->displayName()),
            'valid' => $error === null,
        ]);
    }

    public function validateLoginId(RegistrationLoginIdRequest $request): Presentable
    {
        $error = $request->availabilityError();

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans($error ?? 'xe::usableLoginId'),
            'login_id' => trim($request->loginId()),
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

        expose_trans('xe::passwordIncludeNumber');
        expose_trans('xe::passwordIncludeCharacter');
        expose_trans('xe::passwordIncludeSpecialCharacter');
        expose_trans('xe::enterPasswordConfirmation');

        return XePresenter::make('register.create', [
            'config' => $config,
            'parts' => $parts,
        ]);
    }

    /**
     * 회원가입 인증 메일 발송
     *
     * @param User $user userItem
     *
     * @return void
     */
    protected function sendApproveEmail(UserInterface $user)
    {
        $tokenRepository = app(RegisterTokenRepository::class);

        $address = $user->email;
        $mail = $this->handler->createEmail($user, ['address' => $address], false);

        $token = $tokenRepository->create('register', [
            'email' => $address,
            'user_id' => $user->getId(),
        ]);

        $this->emailBroker->sendEmailForRegisterApprove($mail, $token);
    }
}
