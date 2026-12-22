<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class EnableTermsRequest extends FormRequest
{
    use ValidatesIdentifiers;

    public function orderedTermIds(): array
    {
        return $this->validated('orders');
    }

    public function enabledTermIds(): array
    {
        return $this->validated('enable');
    }

    public function validationData(): array
    {
        return [
            'orders' => array_wrap($this->input('orders')),
            'enable' => array_wrap($this->input('enable') ?: []),
        ];
    }

    public function rules(): array
    {
        return [
            'orders' => [
                'array',
            ],
            'orders.*' => [
                $this->identifier(),
            ],
            'enable' => [
                'array',
            ],
            'enable.*' => [
                $this->identifier(),
            ],
        ];
    }
}
