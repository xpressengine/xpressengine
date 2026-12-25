<?php

/**
 * Class StoreCategoryItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class StoreCategoryItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StoreCategoryItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'word' => [
                'required',
                'string',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'parent_id' => [
                'nullable',
                'integer',
            ],
            'ordering' => [
                'nullable',
                'integer',
            ],
            'site_key' => [
                'nullable',
                'string',
            ],
        ];
    }
}
