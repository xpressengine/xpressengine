<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateJoinGroupRequest extends FormRequest
{
    public function joinGroupId(): mixed
    {
        return $this->validated('join_group');
    }

    public function rules(): array
    {
        return [
            'join_group' => [
                'required',
            ],
        ];
    }
}
