<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class SearchGroupRequest extends FormRequest
{
    public function siteKey(): ?string
    {
        return $this->validated('site_key');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'site_key' => [
                'nullable',
                'string',
            ],
        ];
    }
}
