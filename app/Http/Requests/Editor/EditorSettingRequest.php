<?php

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use Illuminate\Foundation\Http\FormRequest;

final class EditorSettingRequest extends FormRequest
{
    public function editorId(): string
    {
        return $this->validated('editorId');
    }

    public function rules(): array
    {
        return [
            'editorId' => [
                'required',
                'string',
            ],
        ];
    }
}
