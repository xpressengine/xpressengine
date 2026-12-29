<?php

/**
 * Class UserRegisterHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User;

use Xpressengine\Config\ConfigManager;
use Xpressengine\Translation\Translator;

/**
 * Class UserRegisterHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UserRegisterHandler
{
    public const string TERM_AGREE_PRE = 'pre';

    public const string TERM_AGREE_WITH = 'with';

    public const string TERM_AGREE_NOT = 'not';

    protected $config;

    public function __construct()
    {
        $this->config = app(ConfigManager::class)->get('user.register');
    }

    public function updateConfig($attribute)
    {
        $attribute['joinable'] = isset($attribute['joinable']);
        $attribute['display_name_unique'] = isset($attribute['display_name_unique']);
        $attribute['use_display_name'] = isset($attribute['use_display_name']);
        $attribute['use_login_id'] = isset($attribute['use_login_id']);
        $attribute['use_password_confirm'] = isset($attribute['use_password_confirm']);
        $attribute['forms'] = array_keys(array_get($attribute, 'forms', []));
        $attribute['dynamic_fields'] = array_keys(array_get($attribute, 'dynamic_fields', []));

        $passwordRules = '';

        foreach ($attribute['password_rules'] as $rule => $value) {
            if ($rule === 'min') {
                $rule .= ':'.$value;
            }
            $passwordRules .= $rule.'|';
        }
        $attribute['password_rules'] = rtrim($passwordRules, '|');

        foreach ($this->config->getPureAll() as $key => $value) {
            if ($this->isFormField($key)) {
                unset($this->config[$key]);
            }
        }

        foreach ($attribute as $key => $value) {
            if (! $this->isFormField($key)) {
                $this->config->set($key, $value);
            }
        }
        app(ConfigManager::class)->modify($this->config);
    }

    private function isFormField($key)
    {
        return in_array($key, [
            '_token',
            '_method',
            Translator::PREPROCESSOR_FLAG,
        ], true)
            || str_starts_with($key, Translator::PREPROCESSOR_PROTOCOL);
    }
}
