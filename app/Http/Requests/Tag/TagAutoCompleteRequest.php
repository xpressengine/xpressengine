<?php

/**
 * Class TagAutoCompleteRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Tag;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class TagAutoCompleteRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagAutoCompleteRequest extends FormRequest
{
    public function keyword(): string
    {
        return (string) $this->validated('string');
    }

    public function instanceId(): ?string
    {
        $instanceId = $this->validated('instance_id');

        return $instanceId === '' ? null : $instanceId;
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
        return $this->query();
    }
}
