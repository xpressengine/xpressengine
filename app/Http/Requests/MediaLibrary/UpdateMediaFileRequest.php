<?php

/**
 * Class UpdateMediaFileRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdateMediaFileRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateMediaFileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
            ],
            'caption' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'alt_text' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}
