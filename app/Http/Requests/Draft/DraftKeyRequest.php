<?php

/**
 * Class DraftKeyRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Draft;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Class DraftKeyRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DraftKeyRequest extends FormRequest
{
    public function draftKey(): ?string
    {
        return $this->validated('key');
    }

    public function rules(): array
    {
        if (Auth::guest()) {
            return [];
        }

        return [
            'key' => [
                'required',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        return $this->isMethod('GET') ? $this->query() : $this->input();
    }
}
