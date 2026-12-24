<?php

declare(strict_types=1);

namespace App\Http\Requests\Draft;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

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
