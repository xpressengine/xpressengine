<?php

/**
 * Trait HasUserFields
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Xpressengine\Config\ConfigManager;
use Xpressengine\User\UserHandler;

/**
 * Trait HasUserFields
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait HasUserFields
{
    private function userFieldRules(UserHandler $handler): array
    {
        $rules = [];

        if (app(ConfigManager::class)->getVal('user.register.use_display_name') === true) {
            $rules['display_name'] = [
                'required',
            ];
        }

        if ($handler->isUseLoginId() === true) {
            $rules['login_id'] = [
                'required',
                'login_id',
            ];
        }

        return $rules;
    }

    public function userData(): array
    {
        // The user handler also consumes configured dynamic fields and file operations.
        return $this->validated() + $this->except('_token');
    }
}
