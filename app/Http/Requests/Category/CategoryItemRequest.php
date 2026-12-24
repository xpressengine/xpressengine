<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

abstract class CategoryItemRequest extends FormRequest
{
    public function itemId(): int|string|float|bool|null
    {
        return $this->validated('id');
    }

    /**
     * @throws InvalidArgumentHttpException
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($validator->errors()->has('id')) {
            throw new InvalidArgumentHttpException();
        }

        parent::failedValidation($validator);
    }
}
