<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class SkinRequest extends FormRequest
{
    public function skinId(): string
    {
        return $this->validated('skinId');
    }

    public function skinInstanceId(): string
    {
        return $this->validated('instanceId');
    }

    public function rules(): array
    {
        return [
            'skinId' => [
                'required',
                'string',
            ],
            'instanceId' => [
                'required',
                'string',
            ],
        ];
    }

    public function assignmentMode(): string
    {
        $mode = $this->input('mode', 'desktop');
        abort_unless(is_string($mode), 422);

        return $mode;
    }
}
