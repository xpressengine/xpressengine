<?php

declare(strict_types=1);

namespace App\Http\Requests\Install;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

final class CheckDatabaseRequest extends InstallationRequest
{
    public function rules(): array
    {
        return [
            'database_password' => [
                'nullable',
                'string',
            ],
        ] + self::DATABASE_RULES;
    }

    public function messages(): array
    {
        return [
            'database_name.required' => 'Database name is required.',
            'database_driver.in' => 'Unsupported database driver.',
        ];
    }

    protected function failedAuthorization(): never
    {
        $this->reject('Already installed.', Response::HTTP_CONFLICT);
    }

    protected function failedValidation(Validator $validator): never
    {
        $this->reject($validator->errors()->first(), Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    private function reject(string $message, int $status): never
    {
        throw new HttpResponseException(response()->json([
            'result' => false,
            'message' => $message,
        ], $status));
    }
}
