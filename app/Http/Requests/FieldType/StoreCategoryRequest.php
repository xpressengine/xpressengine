<?php

/**
 * Class StoreCategoryRequest
 *
 * @category    Http
 * @package     App\Http\Requests\FieldType
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\FieldType;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class StoreCategoryRequest
 *
 * @category    Http
 * @package     App\Http\Requests\FieldType
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StoreCategoryRequest extends FormRequest
{
    public function categoryName(): mixed
    {
        return $this->validated('categoryName');
    }

    public function rules(): array
    {
        return [
            'categoryName' => [
                'required',
            ],
        ];
    }
}
