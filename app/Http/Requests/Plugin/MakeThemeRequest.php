<?php

/**
 * Class MakeThemeRequest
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
 * Class MakeThemeRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MakeThemeRequest extends FormRequest
{
    public function pluginId(): mixed
    {
        return $this->validated('plugin');
    }

    public function themeName(): string|int|float
    {
        return $this->validated('name');
    }

    public function componentId(): mixed
    {
        return $this->input('id');
    }

    public function componentPath(): mixed
    {
        return $this->input('path');
    }

    public function className(): mixed
    {
        return $this->input('class');
    }

    public function title(): mixed
    {
        return $this->input('title');
    }

    public function description(): mixed
    {
        return $this->input('description');
    }

    public function rules(): array
    {
        return [
            'plugin' => [
                'required',
            ],
            'name' => [
                'required',
                'alpha_dash',
            ],
        ];
    }
}
