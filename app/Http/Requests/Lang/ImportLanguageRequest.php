<?php

declare(strict_types=1);

namespace App\Http\Requests\Lang;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

final class ImportLanguageRequest extends FormRequest
{
    public function sourceName(): string
    {
        return $this->validated('name');
    }

    public function sourcePath(): ?string
    {
        return $this->validated('path');
    }

    public function shouldForce(): bool
    {
        return (bool) $this->input('force');
    }

    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function failedAuthorization(): never
    {
        throw new AuthorizationException(xe_trans('xe::accessDenied'));
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
            ],
            'path' => [
                'nullable',
                'string',
            ],
        ];
    }
}
