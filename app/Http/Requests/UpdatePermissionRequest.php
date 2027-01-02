<?php

/**
 * Class UpdatePermissionRequest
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
 * Class UpdatePermissionRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdatePermissionRequest extends FormRequest
{
    public function siteKey(): ?string
    {
        return $this->validated('site_key');
    }

    public function rules(): array
    {
        return [
            'site_key' => [
                'nullable',
                'string',
            ],
            'accessRating' => [
                'sometimes',
                'string',
            ],
            'accessGroup' => [
                'nullable',
                'string',
            ],
            'accessUser' => [
                'nullable',
                'string',
            ],
            'accessExcept' => [
                'nullable',
                'string',
            ],
            'accessExceptGroup' => [
                'nullable',
                'string',
            ],
        ];
    }
}
