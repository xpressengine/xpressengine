<?php

/**
 * Class AuthController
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
use App\Http\LocalRedirect;
use App\Http\Requests\Auth\AdminAuthRequest;
use App\Http\Requests\Auth\ConfirmEmailRequest;
use App\Http\Requests\Auth\LoginRequest;
use Exception;
use Illuminate\Auth\AuthManager;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Presenter\Exceptions\InvalidPresenterException;
use Xpressengine\Presenter\Exceptions\NotFoundFormatException;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\User\EmailBroker;
use Xpressengine\User\Exceptions\InvalidConfirmationCodeException;
use Xpressengine\User\Exceptions\PendingEmailNotExistsException;
use Xpressengine\User\Guard;
use Xpressengine\User\Models\User;
use Xpressengine\User\TermsHandler;
use Xpressengine\User\UserHandler;

/**
 * Class AuthController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AuthController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected string $redirectTo = '/';

    public function __construct(
        private readonly AuthManager $auth,
        private readonly UserHandler $handler,
        private readonly EmailBroker $emailBroker,
    ) {
        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/auth');

        $this->middleware(
            'auth',
            [
                'only' => [
                    'getConfirm',
                    'getAdminAuth',
                    'postAdminAuth',
                ],
            ],
        );
        $this->middleware(
            'guest',
            [
                'except' => [
                    'getConfirm',
                    'getLogout',
                    'getAdminAuth',
                    'postAdminAuth',
                    'pendingAdmin',
                    'pendingEmail',
                ],
            ],
        );
    }

    /**
     * Show terms
     *
     * @param string $id term id
     *
     * @return Presentable
     */
    public function terms(string $id)
    {
        if (! $term = app(TermsHandler::class)->find($id)) {
            abort(404);
        }

        return api_render('terms', ['term' => $term]);
    }

    /**
     * 이메일 인증 페이지. 사용자가 개인 설정에서 이메일을 추가했을 때, 전송되는 이메일의 링크를 통해 이 페이지에 접근한다.
     *
     * @return RedirectResponse
     *
     * @throws Exception
     */
    public function getConfirm(ConfirmEmailRequest $request)
    {
        $address = $request->email();
        $code = $request->code();

        $email = $this->handler->pendingEmails()->findByAddress(
            $address,
        );

        if ($email === null) {
            // todo: change exception to http exception
            throw new PendingEmailNotExistsException;
        }

        XeDB::beginTransaction();

        try {
            $this->emailBroker->confirmEmail($email, $code);
        } catch (InvalidConfirmationCodeException $e) {
            XeDB::rollback();

            throw new HttpException(
                statusCode: Response::HTTP_FORBIDDEN,
                message: xe_trans('xe::invalidConfirmationCode'),
                previous: $e,
            );
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return redirect('/')->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::verified'),
        ]);
    }

    /**
     * Show the application login form.
     *
     * @return Presentable
     *
     * @throws \Illuminate\Container\EntryNotFoundException
     * @throws \Illuminate\Contracts\Container\CircularDependencyException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function getLogin(Request $request)
    {
        $redirectUrl = LocalRedirect::validate($request, $request->query(
            'redirectUrl',
            $request->session()->pull('url.intended') ?: url()->previous(),
        ));

        // The session also records a guest's logout request as the previous URL.
        if (
            is_string($redirectUrl)
            && $redirectUrl !== $request->url()
            && rtrim((string) parse_url($redirectUrl, PHP_URL_PATH), '/') !== parse_url(route('logout'), PHP_URL_PATH)
        ) {
            $request->session()->put('url.intended', $redirectUrl);
        }

        // common config
        $config = app(ConfigManager::class)->get('user.register');

        $loginRuleName = 'login';

        XeFrontend::rule($loginRuleName, [
            'email' => 'required',
            'password' => 'required',
        ]);

        return XePresenter::make('login', [
            'config' => $config,
            'loginRuleName' => $loginRuleName,
        ]);
    }

    /**
     * Handle a login request to the application.
     *
     * @return RedirectResponse
     *
     * @throws \Illuminate\Container\EntryNotFoundException
     * @throws \Illuminate\Contracts\Container\CircularDependencyException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function postLogin(LoginRequest $request)
    {
        $this->checkCaptcha();

        $credentials = $request->validated();

        $credentials['email'] = trim($credentials['email']);

        $credentials['status'] = [
            User::STATUS_ACTIVATED,
            User::STATUS_PENDING_ADMIN,
            User::STATUS_PENDING_EMAIL,
        ];

        /** @var Guard $guard */
        $guard = $this->auth->guard();

        $pending = null;
        $active = static function (User $user) use (&$pending): bool {
            if ($user->getStatus() === User::STATUS_ACTIVATED) {
                return true;
            }
            $pending = $user;

            return false;
        };

        if ($guard->attemptWhen($credentials, $active, $request->rememberLogin())) {
            return redirect()->to(LocalRedirect::intended($request, $this->redirectPath()));
        }

        if ($pending?->getStatus() === User::STATUS_PENDING_EMAIL) {
            return redirect()->route('auth.pending_email')->with('pending_email', $pending->email);
        }

        if ($pending?->getStatus() === User::STATUS_PENDING_ADMIN) {
            return redirect()->route('auth.pending_admin')->with('pending_admin', true);
        }

        return redirect()->to(LocalRedirect::validate($request, url()->previous()) ?? route('login'))
            ->withInput($request->only('email', 'remember'))
            ->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::msgAccountNotFoundOrDisabled'),
            ]);
    }

    /**
     * 관리자 승인 대기 상태인 회원이 로그인 했을 떄 처리
     *
     * @return RedirectResponse|Redirector|Presentable
     *
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     * @throws RuntimeException If the request has no session.
     */
    public function pendingAdmin(Request $request)
    {
        if (! $request->session()->pull('pending_admin')) {
            return redirect('/');
        }

        return XePresenter::make('pending_admin');
    }

    /**
     * 이메일 인증 대기 상태인 회원이 로그인 했을 떄 처리
     *
     * @return RedirectResponse|Redirector|Presentable
     *
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     * @throws RuntimeException If the request has no session.
     */
    public function pendingEmail(Request $request)
    {
        $email = $request->session()->pull('pending_email');

        if (! $email) {
            return redirect('/');
        }

        return XePresenter::make('pending_email', [
            'user' => (object) ['email' => $email],
        ]);
    }

    /**
     * Log the user out of the application.
     *
     * @return RedirectResponse
     *
     * @throws RuntimeException If the request has no session.
     */
    public function getLogout(Request $request)
    {
        if ($this->auth->guest()) {
            return redirect()->route('login');
        }

        $this->auth->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Get authenticate view for administrator
     *
     * @return Presentable
     *
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function getAdminAuth(ThemeHandler $themeHandler, UrlGenerator $urlGenerator, Request $request)
    {
        if (config('auth.admin.without_theme', true)) {
            $themeHandler->selectBlankTheme();
        }

        $redirectUrl = LocalRedirect::validate($request, $request->query('redirectUrl', $urlGenerator->previous()))
            ?? route('settings.dashboard');

        return XePresenter::make('admin', [
            'redirectUrl' => $redirectUrl,
        ]);
    }

    /**
     * Attempt to authenticate the administrator.
     *
     * @return RedirectResponse
     *
     * @throws ValidationException
     */
    public function postAdminAuth(AdminAuthRequest $request)
    {
        $credentials = $request->validated();

        /** @var Guard $guard */
        $guard = $this->auth->guard();

        if ($guard->attemptAdminAuth($credentials)) {
            return redirect()->to(LocalRedirect::intended($request, route('settings.dashboard'), $request->redirectUrl()));
        }

        return redirect()->to(LocalRedirect::validate($request, url()->previous()) ?? route('auth.admin'))->with(
            'alert',
            [
                'type' => 'failed',
                'message' => xe_trans('xe::msgInvalidPassword'),
            ],
        );
    }

    /**
     * Check captcha
     *
     * @throws \Illuminate\Container\EntryNotFoundException
     * @throws \Illuminate\Contracts\Container\CircularDependencyException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    protected function checkCaptcha()
    {
        $config = app(ConfigManager::class)->get('user.register');

        if ($config->get('useCaptcha', false) === true) {
            if (app(CaptchaManager::class)->verify() !== true) {
                throw new HttpException(
                    statusCode: Response::HTTP_FORBIDDEN,
                    message: xe_trans('xe::msgFailToPassCAPTCHA'),
                );
            }
        }
    }
}
