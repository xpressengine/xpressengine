<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Xpressengine\User\UserHandler;

final class RegistrationDisplayNameRequest extends FormRequest
{
    public function displayName(): string
    {
        return $this->validated('display_name');
    }

    public function rules(): array
    {
        return [
            'display_name' => [
                'required',
                'string',
            ],
        ];
    }

    public function availabilityError(): ?string
    {
        try {
            app(UserHandler::class)->validateDisplayName(trim($this->displayName()));
        } catch (ValidationException $exception) {
            return $exception->errors()['display_name'][0];
        }

        return null;
    }
}
