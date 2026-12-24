<?php

declare(strict_types=1);

namespace App\Http\Requests\DynamicField;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\DynamicField\DynamicFieldHandler;

abstract class DynamicFieldRequest extends FormRequest
{
    public function databaseName(): mixed
    {
        return $this->input('databaseName');
    }

    protected function passedValidation(): void
    {
        $dynamicFieldHandler = app(
            DynamicFieldHandler::class,
        );

        $registry = $dynamicFieldHandler->getRegisterHandler();

        $type = $registry->getType(
            $dynamicFieldHandler,
            $this->validated('typeId'),
        );

        $skin = $registry->getSkin(
            $dynamicFieldHandler,
            $this->input('skinId'),
        );

        validator(
            $this->all(),
            array_merge(
                $type->getSettingsRules(),
                $skin->getSettingsRules(),
            ),
        )->validate();
    }

    public function settings(): array
    {
        // 플러그인별 설정과 다국어 입력은 기본 규칙에 없는 필드도 필요하다.
        return $this->validated() + $this->except('databaseName');
    }
}
