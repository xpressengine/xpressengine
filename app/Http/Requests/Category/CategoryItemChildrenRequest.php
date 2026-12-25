<?php

/**
 * Class CategoryItemChildrenRequest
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
 * Class CategoryItemChildrenRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CategoryItemChildrenRequest extends FormRequest
{
    public function language(): ?string
    {
        return $this->validated('lang');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'lang' => [
                'nullable',
                'string',
            ],
        ];
    }
}
