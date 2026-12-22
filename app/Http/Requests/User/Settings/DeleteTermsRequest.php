<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class DeleteTermsRequest extends FormRequest
{
    use ValidatesIdentifiers;

    public function rules(): array
    {
        return [
            'id' => [
                'array',
            ],
            'id.*' => [
                $this->identifier(),
            ],
        ];
    }
}
