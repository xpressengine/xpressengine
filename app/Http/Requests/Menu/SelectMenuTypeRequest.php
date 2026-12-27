<?php

/**
 * Class SelectMenuTypeRequest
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
 * Class SelectMenuTypeRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SelectMenuTypeRequest extends FormRequest
{
    /**
     * @template T
     * @param T $default
     *
     * @return string|T|null
     */
    public function parentId(mixed $default): mixed
    {
        return $this->validated('parent', $default);
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'parent' => [
                'nullable',
                'string',
            ],
        ];
    }
}
