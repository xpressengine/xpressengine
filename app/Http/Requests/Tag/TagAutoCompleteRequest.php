<?php

declare(strict_types=1);

namespace App\Http\Requests\Tag;

use Illuminate\Foundation\Http\FormRequest;

final class TagAutoCompleteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'string' => [
                'nullable',
                'string',
            ],
            'instance_id' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        return $this->query();
    }
}
