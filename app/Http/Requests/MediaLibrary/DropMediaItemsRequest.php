<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;

final class DropMediaItemsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'target_ids' => [
                'required',
            ],
        ];
    }
}
