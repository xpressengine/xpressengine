<?php

/**
 * Class InstallPluginRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class InstallPluginRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstallPluginRequest extends FormRequest
{
    public const string PLUGIN_ID_PATTERN = '/\A[a-z0-9][a-z0-9._-]*\z/i';

    public function pluginIds(): array
    {
        return $this->validated('pluginId');
    }

    public function rules(): array
    {
        return [
            'pluginId' => [
                'required',
                'array',
            ],
            'pluginId.*' => [
                'required',
                'string',
                'distinct',
                'regex:'.self::PLUGIN_ID_PATTERN,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pluginId.required' => xe_trans('xe::noPluginsSelected'),
        ];
    }
}
