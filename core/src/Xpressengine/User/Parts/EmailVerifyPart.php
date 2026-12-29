<?php

/**
 * Class EmailVerifyPart
 *
 * @category    User
 * @package     Xpressengine\User\Parts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Parts;

use Illuminate\Support\Fluent;
use Illuminate\Support\HtmlString;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Models\PendingEmail;
use Xpressengine\User\Repositories\RegisterTokenRepository;
use Xpressengine\User\UserHandler;

/**
 * Class EmailVerifyPart
 *
 * @deprecated since 3.0.8 회원가입 전 이메일 인증 기능 삭제
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EmailVerifyPart extends RegisterFormPart
{
    public const string ID = 'email';

    public const string NAME = 'xe::emailConfirmationCode';

    public const string DESCRIPTION = 'xe::descEmailConfirmationCode';

    /**
     * Indicates if the form part is implicit
     *
     * @var bool
     */
    protected static $implicit = true;

    /**
     * The view for the form part
     *
     * @var string
     */
    protected static $view = 'register.forms.confirm';

    /**
     * RegisterFormPart constructor.
     *
     * @param Request $request request instance
     */
    public function __construct(Request $request)
    {
        parent::__construct($request);

        $this->addListener();
    }

    /**
     * Get the html string of the form part
     *
     * @return HtmlString|string
     */
    public function render()
    {
        return $this->isEnabled() ? parent::render() : '';
    }

    /**
     * Get validation rules of the form part
     *
     * @return array
     */
    public function rules()
    {
        return $this->isEnabled() ? [
            'register_token' => 'required',
            'code' => 'required',
        ] : [];
    }

    /**
     * Validate the request with the form part rules.
     *
     * @return array
     */
    public function validate()
    {
        parent::validate();

        $returns = [];

        if ($this->isEnabled()) {
            $lang = $this->service(Translator::class);

            if (! $token = $this->getToken($this->request->input('register_token'))) {
                throw new HttpException(400, $lang->trans('xe::msgUnknownTokenForSignUp'));
            }

            $this->getValidationFactory()->extend(
                'email_verify',
                function ($attr, #[SensitiveParameter] $value) use ($token) {
                    return $this->verify($token->get('email'), $value);
                },
                $lang->trans('xe::invalidConfirmationCode'),
            );
            $this->traitValidate($this->request, ['code' => 'required|email_verify']);

            $returns['id'] = $this->getEmail($token->get('email'))->user_id;
        }

        return $returns;
    }

    /**
     * Get data for form part view
     *
     * @return array
     */
    protected function data()
    {
        if (! $token = $this->getToken($this->request->query('token'))) {
            throw new HttpException(
                400,
                $this->service(Translator::class)->trans('xe::msgTokenIsInvalid'),
            );
        }

        $code = $this->request->query('code');

        return [
            'token' => $token,
            'code' => $code,
        ];
    }

    /**
     * Get a token for register
     *
     * @param string $id id
     *
     * @return Fluent|null
     */
    protected function getToken(#[SensitiveParameter] $id)
    {
        return $id ? $this->getTokenRepo()->find($id) : null;
    }

    /**
     * Determine if the form part was enabled
     *
     * @return boolean
     */
    protected function isEnabled()
    {
        //        return $this->service('xe.config')->get('user.register')->get('guard_forced', false);
        return false;
    }

    /**
     * Determine if the given address and code is available
     *
     * @param string $address email address
     * @param string $code code for verify
     *
     * @return bool
     */
    protected function verify(
        $address,
        #[SensitiveParameter]
        $code,
    ) {
        return $this->getEmail($address)->getConfirmationCode() === $code;
    }

    /**
     * Get the email object for the given address
     *
     * @param string $address email address
     *
     * @return PendingEmail|null
     */
    protected function getEmail($address)
    {
        return $this->service(UserHandler::class)->pendingEmails()->findByAddress($address);
    }

    /**
     * Register the event listener
     *
     * @return void
     */
    protected function addListener()
    {
        intercept(
            'XeUser@create',
            'delete_token',
            function ($method, #[SensitiveParameter] $data) {
                $user = $method($data);

                if ($id = $this->request->input('register_token')) {
                    $this->getTokenRepo()->delete($id);
                }

                return $user;
            },
        );
    }

    /**
     * Get the token repository
     *
     * @return RegisterTokenRepository
     */
    protected function getTokenRepo()
    {
        return $this->service(RegisterTokenRepository::class);
    }
}
