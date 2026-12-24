<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Stringable;

final class AddMailRequest extends FormRequest
{
    public function userId(): mixed
    {
        return $this->validated('userId');
    }

    public function address(): string|Stringable
    {
        return $this->validated('address');
    }

    public function rules(): array
    {
        return [
            'userId' => [
                'required',
            ],
            'address' => [
                'required',
                'email',
            ],
        ];
    }
}
