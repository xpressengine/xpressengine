<?php

/**
 * Class MoveMenuItemRequest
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

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class MoveMenuItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MoveMenuItemRequest extends FormRequest
{
    public function ordering(): int|string|float|true
    {
        return $this->validated('ordering');
    }

    public function itemId(): string
    {
        return $this->validated('itemId');
    }

    public function parentId(): string
    {
        return $this->validated('parent');
    }

    public function rules(): array
    {
        return [
            'itemId' => [
                'required',
                'string',
            ],
            'parent' => [
                'required',
                'string',
            ],
            'ordering' => [
                'required',
                'integer',
            ],
        ];
    }
}
