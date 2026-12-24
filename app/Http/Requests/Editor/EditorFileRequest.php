<?php

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use App\Http\Requests\XeFormRequest;
use Illuminate\Contracts\Validation\Validator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class EditorFileRequest extends XeFormRequest
{
    public function fileId(): string
    {
        return $this->validated('fileId');
    }

    public function isMobileByAgent(): bool
    {
        return $this->originalRequest->isMobileByAgent();
    }

    public function validationData(): array
    {
        $id = $this->route('id');

        return [
            'fileId' => filled($id) ? $id : $this->input('fileId'),
        ];
    }

    public function rules(): array
    {
        return [
            'fileId' => [
                'required',
                'string',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new NotFoundHttpException();
    }
}
