<?php

declare(strict_types=1);

namespace App\Http\Requests\WidgetBox;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Widget\Consts\WidgetBoxField;

final class StoreWidgetBoxRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function failedAuthorization(): never
    {
        throw new AccessDeniedHttpException();
    }

    public function rules(): array
    {
        return [
            WidgetBoxField::ID => [
                'required',
            ],
            WidgetBoxField::TITLE => [
                'required',
            ],
        ];
    }
}
