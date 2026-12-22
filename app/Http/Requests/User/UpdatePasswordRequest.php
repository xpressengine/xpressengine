<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\User\Models\User;

final class UpdatePasswordRequest extends FormRequest
{
    public function password(): mixed
    {
        return $this->validated('password');
    }

    public function currentPassword(): ?string
    {
        return $this->validated('current_password');
    }

    public function authorize(): bool
    {
        if (! $this->user() instanceof User) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'password' => [
                'required',
                'confirmed',
                'xe_password',
            ],
        ];
    }
}
