<?php

/**
 * Class ConfirmEmailRequest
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
use Stringable;

/**
 * Class ConfirmEmailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfirmEmailRequest extends FormRequest
{
    public function email(): string|Stringable
    {
        return $this->validated('email');
    }

    public function code(): mixed
    {
        return $this->validated('code');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
            ],
            'code' => [
                'required',
            ],
        ];
    }
}
