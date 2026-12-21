<?php

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use Illuminate\Foundation\Http\FormRequest;

final class EditorHashTagRequest extends FormRequest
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
        return ['string' => $this->query('string'), 'instance_id' => $this->input('instance_id')];
    }
}
