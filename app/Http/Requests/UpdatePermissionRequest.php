<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePermissionRequest extends FormRequest
{
    public function siteKey(): ?string
    {
        return $this->validated('site_key');
    }

    public function rules(): array
    {
        return [
            'site_key' => [
                'nullable',
                'string',
            ],
            'accessRating' => [
                'sometimes',
                'string',
            ],
            'accessGroup' => [
                'nullable',
                'string',
            ],
            'accessUser' => [
                'nullable',
                'string',
            ],
            'accessExcept' => [
                'nullable',
                'string',
            ],
        ];
    }
}
