<?php

/**
 * Class ValidatePasswordRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class ValidatePasswordRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ValidatePasswordRequest extends FormRequest
{
    private bool $valid = true;

    public function rules(): array
    {
        return [
            'password' => [
                'xe_password',
            ],
        ];
    }

    public function isValid(): bool
    {
        return $this->valid;
    }

    // This endpoint reports validity in its normal API response, not a 422.
    protected function failedValidation(Validator $validator): void
    {
        $this->valid = false;
    }
}
