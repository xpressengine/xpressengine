<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

final class SelectMenuTypeRequest extends FormRequest
{
    /**
     * @template T
     * @param T $default
     * @return string|T|null
     */
    public function parentId(mixed $default): mixed
    {
        return $this->validated('parent', $default);
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'parent' => [
                'nullable',
                'string',
            ],
        ];
    }
}
