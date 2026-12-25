<?php

/**
 * Class StoreListingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;
use Stringable;

/**
 * Class StoreListingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StoreListingRequest extends FormRequest
{
    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }

    public function saleType(): array|bool|float|int|string|Stringable
    {
        return $this->query('sale_type', 'free');
    }

    public function orderKey(): bool|float|int|string|Stringable|null
    {
        return $this->validated('order_key');
    }

    public function rules(): array
    {
        return [
            'order_key' => [
                'nullable',
                'in:1,2,3,4,5',
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }
}
