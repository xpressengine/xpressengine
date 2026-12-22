<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class DeleteMailRequest extends FormRequest
{
    public function address(): mixed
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
            ],
        ];
    }
}
