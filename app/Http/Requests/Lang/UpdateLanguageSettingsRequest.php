<?php

declare(strict_types=1);

namespace App\Http\Requests\Lang;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateLanguageSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'locales' => ['required', 'array', 'list', 'min:1'],
            'locales.*' => ['required', 'string', 'distinct', Rule::in(array_keys(config('xe.lang.localeTexts')))],
            'default' => ['required', 'string', 'in_array:locales.*'],
            'fallback' => ['required', 'string', 'in_array:locales.*'],
            'mode' => ['required', 'in:input,route,domain'],
            'auto_detect' => ['sometimes', 'boolean'],
            'domains' => ['required_if:mode,domain', 'array'],
            'domains.*' => ['nullable', 'string', 'max:253'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->input('mode') !== 'domain') {
                return;
            }

            $seen = [];

            foreach ($this->input('locales') as $locale) {
                $host = strtolower($this->input('domains')[$locale] ?? '');

                if (! str_contains($host, '.') || str_ends_with($host, '.') || isset($seen[$host])
                    || filter_var($host, FILTER_VALIDATE_IP) || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                    $validator->errors()->add('domains.'.$locale, xe_trans('xe::localeDomainHelp'));
                }
                $seen[$host] = true;
            }
        }];
    }
}
