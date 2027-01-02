<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

final class UserListRequest extends FormRequest
{
    /** @var array<string, string> */
    private array $dateErrors = [];

    /**
     * @return array<string, string>
     */
    public function dateErrors(): array
    {
        return $this->dateErrors;
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return $this->query->all();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        // Render the invalid GET in place instead of redirecting to the previous member list.
        $errors = $validator->errors();

        foreach ($errors->keys() as $field) {
            $this->dateErrors[$field] = $errors->first($field);
        }
    }
}
