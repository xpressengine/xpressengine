<?php

/**
 * Class PasswordController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\Auth;

use App\Events\UserPasswordResettingEvent;
use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordResetLinkRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use UnexpectedValueException;
use Xpressengine\AppConfig\Services\SmtpConfigService;
use Xpressengine\Presenter\Exceptions\InvalidPresenterException;
use Xpressengine\Presenter\Exceptions\NotFoundFormatException;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\PasswordValidator;
use Xpressengine\User\UserHandler;

/**
 * Class PasswordController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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

    private readonly StatefulGuard $auth;

    /**
     * @param StatefulGuard $auth
     */
    public function __construct(
        Guard $auth,
        private readonly PasswordBroker $passwords,
        private readonly SmtpConfigService $smtpConfigService,
        private readonly UserHandler $handler,
        private readonly Config $config,
        private readonly PasswordValidator $passwordValidator,
    ) {
        $this->auth = $auth;
        XeTheme::selectSiteTheme();
        XePresenter::setSkinTargetId('user/auth');

        $this->middleware('guest');
    }

    /**
     * Display the form to request a password reset link.
     *
     * @return Presentable
     *
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function getReset()
    {
        $email = Session::get('email');

        $isSmtpRegistered = $this->smtpConfigService->isSmtpRegistered();

        return XePresenter::make('reset', [
            'email' => $email,
            'isSmtpRegistered' => $isSmtpRegistered,
        ]);
    }

    /**
     * Send a reset link to the given user.
     *
     * @return RedirectResponse
     *
     * @throws ValidationException
     * @throws UnexpectedValueException If the user does not support password resets.
     */
    public function postReset(PasswordResetLinkRequest $request)
    {
        $credentials = $request->validated();
        $resetLinkStatus = $this->passwords->sendResetLink($credentials);
        $email = $credentials['email'];

        return match ($resetLinkStatus) {
            PasswordBroker::RESET_LINK_SENT => redirect()->back()->with(
                'status',
                $resetLinkStatus,
            )->with(
                'email',
                $email,
            ),
            PasswordBroker::INVALID_USER => redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::emailNotRegisteredOrPendingRegistration'),
            ]),
            PasswordBroker::RESET_THROTTLED => redirect()->back()->with('alert', [
                'type' => 'info',
                'message' => xe_trans('xe::checkSentEmail'),
            ]),
            default => redirect()->back()->with('status', $resetLinkStatus),
        };
    }

    /**
     * Display the password reset view for the given token.
     *
     * @return Presentable
     *
     * @throws NotFoundHttpException If no reset token was supplied.
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function getPassword(Request $request)
    {
        $token = $request->query('token');
        $email = $request->query('email');

        if (is_null($token)) {
            throw new NotFoundHttpException;
        }

        return XePresenter::make('password', [
            'email' => $email,
            'token' => $token,
        ]);
    }

    /**
     * Reset the given user's password.
     *
     * @return RedirectResponse
     *
     * @throws BindingResolutionException
     * @throws ValidationException
     * @throws UnexpectedValueException If the user does not support password resets.
     */
    public function postPassword(ResetPasswordRequest $request)
    {
        $credentials = $request->validated();

        Event::dispatch(new UserPasswordResettingEvent($credentials));

        $loggedIn = false;
        $passwordResetStatus = $this->passwords->reset(
            $credentials,
            function ($user, #[SensitiveParameter] $password) use (&$loggedIn) {
                $this->handler->update($user, ['password' => $password]);
                Event::dispatch(new PasswordReset($user));

                if ($this->config->get('xe.user.registrationAutoLogin')
                    && $user->fresh()?->getStatus() === \Xpressengine\User\Models\User::STATUS_ACTIVATED) {
                    $this->auth->login($user);
                    $loggedIn = true;
                }
            },
        );

        switch ($passwordResetStatus) {
            case PasswordBroker::PASSWORD_RESET:
                if ($loggedIn) {
                    return redirect('/')->with('status', PasswordBroker::PASSWORD_RESET);
                } else {
                    return redirect(route('login'))->with('status', PasswordBroker::PASSWORD_RESET);
                }

                // no break
            case PasswordBroker::INVALID_USER:
                return redirect()->back()
                    ->withInput(['email' => $credentials['email']])
                    ->with('alert', [
                        'type' => 'danger',
                        'message' => xe_trans('xe::userNotFound'),
                    ]);

            case PasswordBroker::INVALID_TOKEN:
                return redirect()->back()
                    ->withInput(['email' => $credentials['email']])
                    ->with('alert', [
                        'type' => 'danger',
                        'message' => xe_trans('xe::msgTokenIsInvalid'),
                    ]);

            default:
                return redirect()->back()
                    ->withInput(['email' => $credentials['email']])
                    ->with('alert', [
                        'type' => 'danger',
                        'message' => $this->passwordValidator->getMessage(),
                    ]);
        }
    }
}
