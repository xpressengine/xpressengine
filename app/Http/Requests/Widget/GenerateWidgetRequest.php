<?php

declare(strict_types=1);

namespace App\Http\Requests\Widget;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Consts\WidgetXml;

final class GenerateWidgetRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            WidgetXml::ATTRIBUTE_PREFIX.WidgetAttribute::ID => [
                'required',
                'string',
            ],
        ];
    }
}
