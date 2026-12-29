<?php

/**
 * Class DeleteUsersRequest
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

/**
 * Class DeleteUsersRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DeleteUsersRequest extends FormRequest
{
    use ValidatesIdentifiers;

    public function userIds(): array
    {
        return $this->validated('userId', []);
    }

    public function validationData(): array
    {
        return [
            'userId' => array_wrap($this->input('userId')),
        ];
    }

    public function rules(): array
    {
        return [
            'userId' => [
                'array',
            ],
            'userId.*' => [
                $this->identifier(),
            ],
        ];
    }
}
