<?php

/**
 * Class DestroyDynamicFieldRequest
 *
 * @category    Http
 * @package     App\Http\Requests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\DynamicField;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class DestroyDynamicFieldRequest
 *
 * @category    Http
 * @package     App\Http\Requests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DestroyDynamicFieldRequest extends FormRequest
{
    public function fieldId(): string
    {
        return $this->validated('id');
    }

    public function group(): string
    {
        return $this->validated('group');
    }

    public function databaseName(): ?string
    {
        return $this->validated('databaseName');
    }

    public function rules(): array
    {
        return [
            'group' => [
                'required',
                'string',
            ],
            'id' => [
                'required',
                'string',
            ],
            'databaseName' => [
                'nullable',
                'string',
            ],
        ];
    }
}
