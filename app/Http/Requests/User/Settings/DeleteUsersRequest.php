<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class DeleteUsersRequest extends FormRequest
{
    use ValidatesIdentifiers;

    public function userIds(): array
    {
        return $this->validated('userId', []);
    }

    public function validationData(): array
    {
        return [
            'userId' => array_wrap($this->input('userId')),
        ];
    }

    public function rules(): array
    {
        return [
            'userId' => [
                'array',
            ],
            'userId.*' => [
                $this->identifier(),
            ],
        ];
    }
}
