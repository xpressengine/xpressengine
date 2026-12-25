<?php

/**
 * Class MakePluginRequest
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
 * Class MakePluginRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MakePluginRequest extends FormRequest
{
    public function pluginName(): string|int|float
    {
        return $this->validated('name');
    }

    public function vendorName(): string|int|float
    {
        return $this->validated('vendor');
    }

    public function pluginNamespace(): mixed
    {
        return $this->input('namespace');
    }

    public function title(): mixed
    {
        return $this->input('title');
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'alpha_dash',
            ],
            'vendor' => [
                'required',
                'alpha_dash',
            ],
        ];
    }
}
