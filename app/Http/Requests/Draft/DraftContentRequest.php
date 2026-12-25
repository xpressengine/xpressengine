<?php

/**
 * Class DraftContentRequest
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
 * Class DraftContentRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DraftContentRequest extends FormRequest
{
    protected const bool UPDATING = false;

    public function draftKey(): ?string
    {
        return $this->validated('key');
    }

    public function rules(): array
    {
        if (Auth::guest()) {
            return [];
        }

        $rules = [
            'rep' => [
                'required',
                'string',
            ],
        ];

        if (! static::UPDATING) {
            $rules['key'] = [
                'required',
                'string',
            ];
        }

        return $rules;
    }

    public function representative(): mixed
    {
        return $this->input($this->validated('rep'));
    }

    public function body(): array
    {
        return $this->except(
            static::UPDATING
                ? ['_token', 'rep']
                : ['_token', 'rep', 'key'],
        );
    }
}
