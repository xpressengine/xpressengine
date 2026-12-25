<?php

/**
 * Class AddMailRequest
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

use Illuminate\Foundation\Http\FormRequest;
use Stringable;

/**
 * Class AddMailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AddMailRequest extends FormRequest
{
    public function userId(): mixed
    {
        return $this->validated('userId');
    }

    public function address(): string|Stringable
    {
        return $this->validated('address');
    }

    public function rules(): array
    {
        return [
            'userId' => [
                'required',
            ],
            'address' => [
                'required',
                'email',
            ],
        ];
    }
}
