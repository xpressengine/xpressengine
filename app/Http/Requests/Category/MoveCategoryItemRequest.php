<?php

/**
 * Class MoveCategoryItemRequest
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
 * Class MoveCategoryItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MoveCategoryItemRequest extends CategoryItemRequest
{
    public function parentId(): int|string|float|bool|null
    {
        return $this->validated('parent_id');
    }

    public function ordering(): int|string|float|bool|null
    {
        return $this->validated('ordering', 0);
    }

    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'integer',
            ],
            'parent_id' => [
                'nullable',
                'integer',
            ],
            'ordering' => [
                'nullable',
                'integer',
            ],
        ];
    }
}
