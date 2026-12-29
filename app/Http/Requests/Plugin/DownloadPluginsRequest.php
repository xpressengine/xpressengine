<?php

/**
 * Class DownloadPluginsRequest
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
 * Class DownloadPluginsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DownloadPluginsRequest extends FormRequest
{
    public function pluginSelections(): array
    {
        return $this->validated('plugin', []);
    }

    public function rules(): array
    {
        return [
            'plugin' => [
                'sometimes',
                'array',
            ],
            'plugin.*' => [
                'array',
            ],
            'plugin.*.update' => [
                'sometimes',
                'boolean',
            ],
            'plugin.*.version' => [
                'nullable',
                'string',
            ],
        ];
    }
}
