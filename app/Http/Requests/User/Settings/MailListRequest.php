<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class MailListRequest extends FormRequest
{
    public function userId(): mixed
    {
        return $this->validated('userId');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'userId' => [
                'required',
            ],
        ];
    }
}
