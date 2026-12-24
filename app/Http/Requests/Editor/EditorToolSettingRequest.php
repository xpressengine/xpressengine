<?php

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use Illuminate\Foundation\Http\FormRequest;

final class EditorToolSettingRequest extends FormRequest
{
    public function inheritsTools(): bool
    {
        return (bool) $this->validated('inherit');
    }

    public function tools(): array
    {
        return $this->validated('tools', []);
    }

    public function rules(): array
    {
        return $this->route('instanceId') === null
            ? [
                'tools' => [
                    'array',
                ],
            ]
            : [
                'inherit' => [
                    'nullable',
                    'boolean',
                ],
                'tools' => [
                    'array',
                ],
            ];
    }
}
