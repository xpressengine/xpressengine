<?php

declare(strict_types=1);

namespace App\Http\Requests\DynamicField;

use App\Http\Sections\DynamicFieldSection;

final class StoreDynamicFieldRequest extends DynamicFieldRequest
{
    public function rules(): array
    {
        return DynamicFieldSection::getCreateRules();
    }
}
