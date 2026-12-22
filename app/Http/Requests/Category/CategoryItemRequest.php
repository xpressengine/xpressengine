<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

abstract class CategoryItemRequest extends FormRequest
{
    public function itemId(): int|string|float|bool|null
    {
        return $this->validated('id');
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($validator->errors()->has('id')) {
            throw new InvalidArgumentHttpException;
        }

        parent::failedValidation($validator);
    }
}
