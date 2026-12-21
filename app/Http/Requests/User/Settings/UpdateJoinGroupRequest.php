<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateJoinGroupRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'join_group' => [
                'required',
            ],
        ];
    }
}
