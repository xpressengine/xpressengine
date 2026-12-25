<?php

/**
 * Class UpdateMediaSettingsRequest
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
 * Class UpdateMediaSettingsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateMediaSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'max_size' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'disallow_extensions' => [
                'nullable',
                'string',
            ],
        ];

        foreach (['s', 'm', 'l', 'max'] as $size) {
            foreach (['width', 'height'] as $axis) {
                $rules["dimensions_{$size}_{$axis}"] = [
                    'nullable',
                    'integer',
                    'min:0',
                ];
            }
        }

        return $rules;
    }
}
