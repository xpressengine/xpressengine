<?php

/**
 * Class RegistrationEmailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Config\ConfigManager;
use Xpressengine\User\Models\User;

/**
 * Class RegistrationEmailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegistrationEmailRequest extends FormRequest
{
    public function email(): string
    {
        return $this->validated('email');
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
            ],
        ];
    }

    public function availabilityError(): ?string
    {
        if (app(ConfigManager::class)->getVal('user.register.guard_forced') === true
            && $this->user()->getPendingEmail() !== null) {
            return 'xe::pendingEmailAlreadyExists';
        }

        return User::where('email', $this->email())->exists() ? 'xe::emailAlreadyExists' : null;
    }
}
