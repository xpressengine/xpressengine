<?php

/**
 * Class EnableTermsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class EnableTermsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EnableTermsRequest extends FormRequest
{
    use ValidatesIdentifiers;

    public function orderedTermIds(): array
    {
        return $this->validated('orders');
    }

    public function enabledTermIds(): array
    {
        return $this->validated('enable');
    }

    public function validationData(): array
    {
        return [
            'orders' => array_wrap($this->input('orders')),
            'enable' => array_wrap($this->input('enable') ?: []),
        ];
    }

    public function rules(): array
    {
        return [
            'orders' => [
                'array',
            ],
            'orders.*' => [
                $this->identifier(),
            ],
            'enable' => [
                'array',
            ],
            'enable.*' => [
                $this->identifier(),
            ],
        ];
    }
}
