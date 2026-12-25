<?php

/**
 * Class RegisterAdditionalInfoRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Facades\XeDynamicField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Xpressengine\User\Models\User;

/**
 * Class RegisterAdditionalInfoRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterAdditionalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    public function fields(): Collection
    {
        return collect(XeDynamicField::gets('user'))->filter(function ($field) {
            if (! $field->isEnabled()) {
                return false;
            }

            $rules = explode('|', implode('|', $field->getRules()));

            return in_array(
                'required',
                array_map(Str::snake(...), $rules),
                true,
            );
        });
    }

    public function fieldRules(Collection $fields): array
    {
        $rules = $fields->map(
            fn ($field) => $field->getRules(),
        )->collapse()->all();

        $rules = array_diff_key(
            $rules,
            $this->user()->filter($rules),
        );

        unset(
            $rules['group_id'], $rules['profile_img_file'],
        );

        return $rules;
    }

    public function rules(): array
    {
        return $this->isMethod('POST') ? $this->fieldRules($this->fields()) : [];
    }
}
