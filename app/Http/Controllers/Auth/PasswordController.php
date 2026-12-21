<?php

/**
 * Class PasswordController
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

use App\Events\UserPasswordResettingEvent;
use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\AppConfig\Services\SmtpConfigService;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\PasswordValidator;
use Xpressengine\User\UserHandler;

/**
 * Class PasswordController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    /**
     * The Guard implementation.
     *
     * @var StatefulGuard
     */
    protected $auth;

    /**
     * The password broker implementation.
     *
     * @var PasswordBroker
     */
    protected $passwords;

    /**
     * @var UserHandler
     */
    protected $handler;

    /**
     * @var SmtpConfigService
     */
    protected $smtpConfigService;

    /**
     * Create a new password controller instance.
     *
     * @param Guard $auth Guard instance
     * @param PasswordBroker $passwords PasswordBroker instance
     */
    public function __construct(Guard $auth, PasswordBroker $passwords, SmtpConfigService $smtpConfigService)
    {
        $this->auth = $auth;
        $this->passwords = $passwords;
        $this->smtpConfigService = $smtpConfigService;
        $this->handler = app(UserHandler::class);

        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/auth');

        $this->middleware('guest');
    }

    /**
     * Display the form to request a password reset link.
     *
     * @return Presentable
     */
    public function getReset()
    {
        $email = Session::get('email');

        $isSmtpRegistered = $this->smtpConfigService->isSmtpRegistered();

        return XePresenter::make('reset', compact('email', 'isSmtpRegistered'));
    }

    /**
     * Send a reset link to the given user.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function postReset(Request $request)
    {
        $this->validate($request, ['email' => 'required|email']);

        $resetLinkStatus = $this->passwords->sendResetLink($request->only('email'));

        $email = $request->input('email');

        switch ($resetLinkStatus) {
            case PasswordBroker::RESET_LINK_SENT:
                return redirect()->back()->with('status', PasswordBroker::RESET_LINK_SENT)->with('email', $email);

            case PasswordBroker::INVALID_USER:
                return redirect()->back()->with('alert', [
                    'type' => 'danger',
                    'message' => xe_trans('xe::emailNotRegisteredOrPendingRegistration'),
                ]);
        }
    }

    /**
     * Display the password reset view for the given token.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function getPassword(Request $request)
    {
        $token = $request->query('token');
        $email = $request->query('email');

        if (is_null($token)) {
            throw new NotFoundHttpException;
        }

        return XePresenter::make('password', compact('email', 'token'));
    }

    /**
     * Reset the given user's password.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function postPassword(Request $request)
    {
        $this->validate($request, [
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|xe_password',
        ]);

        $credentials = $request->only('email', 'password', 'password_confirmation', 'token');

        Event::dispatch(new UserPasswordResettingEvent($credentials));

        $passwordResetStatus = $this->passwords->reset(
            $credentials,
            function ($user, $password) {
                $this->handler->update($user, compact('password'));
                Event::dispatch(new PasswordReset($user));

                if (app('config')->get('xe.user.registrationAutoLogin') == true) {
                    $this->auth->login($user);
                }
            },
        );

        switch ($passwordResetStatus) {
            case PasswordBroker::PASSWORD_RESET:
                if (app('config')->get('xe.user.registrationAutoLogin') == true) {
                    return redirect('/')->with('status', PasswordBroker::PASSWORD_RESET);
                } else {
                    return redirect(route('login'))->with('status', PasswordBroker::PASSWORD_RESET);
                }

            case PasswordBroker::INVALID_USER:
                return redirect()->back()
                    ->withInput($request->only('email'))
                    ->with('alert', [
                        'type' => 'danger',
                        'message' => xe_trans('xe::userNotFound'),
                    ]);

            case PasswordBroker::INVALID_TOKEN:
                return redirect()->back()
                    ->withInput($request->only('email'))
                    ->with('alert', [
                        'type' => 'danger',
                        'message' => xe_trans('xe::msgTokenIsInvalid'),
                    ]);

            default:
                return redirect()->back()
                    ->withInput($request->only('email'))
                    ->with('alert', [
                        'type' => 'danger',
                        'message' => app(PasswordValidator::class)->getMessage(),
                    ]);
        }
    }
}
