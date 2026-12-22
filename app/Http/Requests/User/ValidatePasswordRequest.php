<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

final class ValidatePasswordRequest extends FormRequest
{
    private bool $valid = true;

    public function rules(): array
    {
        return [
            'password' => [
                'xe_password',
            ],
        ];
    }

    // This endpoint reports validity in its normal API response, not a 422.
    protected function failedValidation(Validator $validator): void
    {
        $this->valid = false;
    }

    public function isValid(): bool
    {
        return $this->valid;
    }
}
