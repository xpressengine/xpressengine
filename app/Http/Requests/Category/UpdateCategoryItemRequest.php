<?php

/**
 * Class UpdateCategoryItemRequest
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

/**
 * Class UpdateCategoryItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateCategoryItemRequest extends CategoryItemRequest
{
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'integer',
            ],
            'word' => [
                'required',
                'string',
            ],
            'description' => [
                'nullable',
                'string',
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
