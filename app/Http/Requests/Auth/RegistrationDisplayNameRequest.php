<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Xpressengine\User\UserHandler;

final class RegistrationDisplayNameRequest extends FormRequest
{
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
            app(UserHandler::class)->validateDisplayName(trim($this->validated('display_name')));
        } catch (ValidationException $exception) {
            return $exception->errors()['display_name'][0];
        }

        return null;
    }
}
