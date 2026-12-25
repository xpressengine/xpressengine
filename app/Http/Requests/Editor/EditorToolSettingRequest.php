<?php

/**
 * Class EditorToolSettingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class EditorToolSettingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorToolSettingRequest extends FormRequest
{
    public function inheritsTools(): bool
    {
        return (bool) $this->validated('inherit');
    }

    public function tools(): array
    {
        return $this->validated('tools', []);
    }

    public function rules(): array
    {
        return $this->route('instanceId') === null
            ? [
                'tools' => [
                    'array',
                ],
            ]
            : [
                'inherit' => [
                    'nullable',
                    'boolean',
                ],
                'tools' => [
                    'array',
                ],
            ];
    }
}
