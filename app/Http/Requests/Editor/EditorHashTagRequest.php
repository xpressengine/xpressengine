<?php

/**
 * Class EditorHashTagRequest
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
 * Class EditorHashTagRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorHashTagRequest extends FormRequest
{
    public function keyword(): string
    {
        return (string) $this->validated('string');
    }

    public function instanceId(): ?string
    {
        return $this->validated('instance_id');
    }

    public function rules(): array
    {
        return [
            'string' => [
                'nullable',
                'string',
            ],
            'instance_id' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        return [
            'string' => $this->query('string'),
            'instance_id' => $this->input('instance_id'),
        ];
    }
}
