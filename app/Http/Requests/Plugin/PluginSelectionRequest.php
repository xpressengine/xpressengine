<?php

/**
 * Class PluginSelectionRequest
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
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Class PluginSelectionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginSelectionRequest extends FormRequest
{
    public function pluginIds(): array
    {
        return $this->validated('pluginId');
    }

    public function forceDeletion(): bool
    {
        return $this->boolean('force');
    }

    public function rules(): array
    {
        return [
            'pluginId.*' => [
                'required',
                'string',
                'distinct',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $pluginIds = $this->input('pluginId');

        if (! is_array($pluginIds) || ! $pluginIds) {
            throw new HttpException(422, xe_trans('xe::noPluginsSelected'));
        }
    }
}
