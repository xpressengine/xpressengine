<?php

/**
 * Class CreateMenuItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Menu;

/**
 * Class CreateMenuItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CreateMenuItemRequest extends MenuItemFormRequest
{
    public function parentId(): mixed
    {
        return $this->query('parent');
    }

    public function selectedType(): mixed
    {
        return $this->validated('selectType');
    }

    public function rules(): array
    {
        return [
            'selectType' => [
                'required',
            ],
        ];
    }
}
