<?php

/**
 * Class DefaultPart
 *
 * @category    User
 * @package     Xpressengine\User\Parts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Parts;

use Xpressengine\Config\ConfigManager;
use Xpressengine\User\UserHandler;

/**
 * Class DefaultPart
 *
 * @category    User
 * @package     Xpressengine\User\Parts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DefaultPart extends RegisterFormPart
{
    public const string ID = 'default-info';

    public const string NAME = 'xe::defaultInfo';

    public const string DESCRIPTION = 'xe::descDefaultInfo';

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
    protected static $view = 'register.forms.new_default';

    /**
     * Get validation rules of the form part
     *
     * @return array
     */
    public function rules()
    {
        $rules = [
            'email' => 'required|email',
            'password' => 'required|xe_password',
        ];

        if (app(ConfigManager::class)->getVal('user.register.use_display_name') === true) {
            $rules['display_name'] = 'required';
        }

        if (app(UserHandler::class)->isUseLoginId() === true) {
            $rules['login_id'] = 'required|login_id';
        }

        return $rules;
    }

    /**
     * validate
     * 기존에 존재하는 스킨에 비밀번호 확인 필드가 있는 경우를 대비해서 유효성 검사 조건 추가
     *
     * @return void
     */
    public function validate()
    {
        $rules = $this->rules();

        if ($this->request->has('password_confirmation') === true) {
            $rules['password'] .= '|confirmed';
        }

        $this->traitValidate($this->request, $rules, [], [
            'login_id' => '아이디',
            'email' => '이메일',
            'display_name' => '닉네임',
            'password' => '비밀번호',
        ]);
    }
}
