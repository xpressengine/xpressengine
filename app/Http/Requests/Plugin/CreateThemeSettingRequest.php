<?php

/**
 * Class CreateThemeSettingRequest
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
 * Class CreateThemeSettingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CreateThemeSettingRequest extends FormRequest
{
    public function themeComponentId(): string
    {
        return $this->validated('theme');
    }

    public function title(): string
    {
        return (string) $this->validated('title');
    }

    public function rules(): array
    {
        return [
            'theme' => [
                'required',
                'string',
            ],
            'title' => [
                'nullable',
                'string',
            ],
        ];
    }
}
