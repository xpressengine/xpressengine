<?php

/**
 * Class AuthController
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
use Exception;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Config\ConfigManager;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AuthController extends Controller
{
    use AuthenticatesUsers;

    /**
     * The Guard implementation.
     *
     * @var Guard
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
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * AuthController constructor.
     */
    public function __construct()
    {
        $this->auth = app('auth');
        $this->handler = app(UserHandler::class);
        $this->emailBroker = app(EmailBroker::class);

        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/auth');

        $this->middleware(
            'auth',
            [
                'only' => [
                    'getConfirm',
                    'getLogout',
                    'getAdminAuth',
                    'postAdminAuth',
                    'pendingAdmin',
                    'pendingEmail',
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
     * @return Presentable
     */
    public function terms($id)
    {
        if (! $term = app(TermsHandler::class)->find($id)) {
            abort(404);
        }

        return api_render('terms', compact('term'));
    }

    /**
     * 이메일 인증 페이지. 사용자가 개인 설정에서 이메일을 추가했을 때, 전송되는 이메일의 링크를 통해 이 페이지에 접근한다.
     *
     * @param Request $request request
     * @return RedirectResponse
     * @throws Exception
     */
    public function getConfirm(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email',
            'code' => 'required',
        ]);

        $address = $request->query('email');
        $code = $request->query('code');

        $email = $this->handler->pendingEmails()->findByAddress($address);

        if ($email === null) {
            // todo: change exception to http exception
            throw new PendingEmailNotExistsException;
        }

        XeDB::beginTransaction();

        try {
            $this->emailBroker->confirmEmail($email, $code);
        } catch (InvalidConfirmationCodeException $e) {
            XeDB::rollback();

            throw new HttpException(Response::HTTP_FORBIDDEN, xe_trans('xe::invalidConfirmationCode'), $e);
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
     * @param Request $request request
     * @return Presentable
     */
    public function getLogin(Request $request)
    {
        $redirectUrl = $request->query(
            'redirectUrl',
            $request->session()->pull('url.intended') ?: url()->previous(),
        );

        if ($redirectUrl !== $request->url()) {
            $request->session()->put('url.intended', $redirectUrl);
        }

        // common config
        $config = app(ConfigManager::class)->get('user.register');

        $loginRuleName = 'login';

        XeFrontend::rule($loginRuleName, [
            'email' => 'required',
            'password' => 'required',
        ]);

        return XePresenter::make('login', compact('config', 'loginRuleName'));
    }

    /**
     * Handle a login request to the application.
     *
     * @param Request $request request
     * @return RedirectResponse
     * @throws Exception
     */
    public function postLogin(Request $request)
    {
        $this->validate($request, [
            'email' => 'required',
            'password' => 'required',
        ]);

        $this->checkCaptcha();

        $credentials = $request->only('email', 'password');

        $credentials['email'] = trim($credentials['email']);

        $credentials['status'] = [
            User::STATUS_ACTIVATED,
            User::STATUS_PENDING_ADMIN,
            User::STATUS_PENDING_EMAIL,
        ];

        if ($this->auth->attempt($credentials, $request->has('remember'))) {
            $user = $this->auth->user();

            switch ($user->getStatus()) {
                case User::STATUS_PENDING_ADMIN:
                    return redirect()->route('auth.pending_admin');

                case User::STATUS_PENDING_EMAIL:
                    return redirect()->route('auth.pending_email');

                default:
                    return redirect()->intended($this->redirectPath());
            }
        }

        return redirect()->back()
            ->withInput($request->only('email', 'remember'))
            ->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::msgAccountNotFoundOrDisabled'),
            ]);
    }

    /**
     * 관리자 승인 대기 상태인 회원이 로그인 했을 떄 처리
     *
     * @param Request $request request
     *
     * @return RedirectResponse|Redirector|Presentable
     */
    public function pendingAdmin(Request $request)
    {
        $user = $this->auth->user();

        if ($user->getStatus() === User::STATUS_ACTIVATED) {
            return redirect('/');
        }

        $this->auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return XePresenter::make('pending_admin');
    }

    /**
     * 이메일 인증 대기 상태인 회원이 로그인 했을 떄 처리
     *
     * @param Request $request request
     *
     * @return RedirectResponse|Redirector|Presentable
     */
    public function pendingEmail(Request $request)
    {
        $user = $this->auth->user();

        if ($user->getStatus() === User::STATUS_ACTIVATED) {
            return redirect('/');
        }

        $this->auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return XePresenter::make('pending_email', compact('user'));
    }

    /**
     * Log the user out of the application.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function getLogout(Request $request)
    {
        $this->auth->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Get authenticate view for administrator
     *
     * @param ThemeHandler $themeHandler ThemeHandler instance
     * @param UrlGenerator $urlGenerator UrlGenerator instance
     * @param Request $request request
     * @return Presentable
     */
    public function getAdminAuth(ThemeHandler $themeHandler, UrlGenerator $urlGenerator, Request $request)
    {
        if (config('auth.admin.without_theme', true) == true) {
            $themeHandler->selectBlankTheme();
        }

        $redirectUrl = $request->query('redirectUrl', $urlGenerator->previous());

        return XePresenter::make('admin', compact('redirectUrl'));
    }

    /**
     * Attempt authenticate for administrator
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function postAdminAuth(Request $request)
    {
        $this->validate($request, [
            'password' => 'required',
        ]);

        $credentials = $request->only('password');

        if ($this->auth->attemptAdminAuth($credentials)) {
            $redirectUrl = $request->input('redirectUrl');

            return redirect()->intended($redirectUrl);
        }

        return redirect()->back()->with(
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
     * @return void
     */
    protected function checkCaptcha()
    {
        $config = app(ConfigManager::class)->get('user.register');

        if ($config->get('useCaptcha', false) === true) {
            if (app(CaptchaManager::class)->verify() !== true) {
                throw new HttpException(Response::HTTP_FORBIDDEN, xe_trans('xe::msgFailToPassCAPTCHA'));
            }
        }
    }
}
