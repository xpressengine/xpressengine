<?php

/**
 * Class EditLegacyThemeFileRequest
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
 * Class EditLegacyThemeFileRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditLegacyThemeFileRequest extends FormRequest
{
    public function themeId(): string
    {
        return $this->validated('theme');
    }

    public function fileName(): ?string
    {
        return $this->validated('file');
    }

    public function validationData(): array
    {
        return [
            'theme' => $this->input('theme'),
            'file' => $this->query('file'),
        ];
    }

    public function rules(): array
    {
        return [
            'theme' => [
                'required',
                'string',
            ],
            'file' => [
                'nullable',
                'string',
            ],
        ];
    }
}
