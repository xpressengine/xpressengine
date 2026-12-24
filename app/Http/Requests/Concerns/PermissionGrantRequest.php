<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Illuminate\Foundation\Http\FormRequest;

abstract class PermissionGrantRequest extends FormRequest
{
    public const array ABILITIES = [];

    public function rules(): array
    {
        $rules = [];

        foreach (static::ABILITIES as $ability) {
            $rules[$ability.'Mode'] = [
                'nullable',
                'string',
            ];

            $rules[$ability.'Rating'] = [
                'nullable',
                'string',
            ];

            // The permission UI sends comma-separated IDs or checkbox arrays.
            foreach (['Group', 'User', 'Except', 'ExceptGroup', 'VGroup'] as $suffix) {
                $field = $ability.$suffix;

                if (is_array($this->input($field))) {
                    $rules[$field] = [
                        'array',
                    ];
                    $rules[$field.'.*'] = [
                        'string',
                    ];
                } else {
                    $rules[$field] = [
                        'nullable',
                        'string',
                    ];
                }
            }
        }

        return $rules;
    }
}
