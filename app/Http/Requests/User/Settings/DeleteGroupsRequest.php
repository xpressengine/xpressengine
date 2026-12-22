<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class DeleteGroupsRequest extends FormRequest
{
    public function groupIds(): array
    {
        return $this->validated('id');
    }

    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'array',
            ],
        ];
    }
}
