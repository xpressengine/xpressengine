<?php

/**
 * Class UpdateRegisterSettingsRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdateRegisterSettingsRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateRegisterSettingsRequest extends FormRequest
{
    public function minimumPasswordLength(): int|float|string
    {
        return $this->validated('password_rules.min');
    }

    public function rules(): array
    {
        return [
            'password_rules.min' => [
                'required',
                'numeric',
                'min:4',
            ],
        ];
    }
}
