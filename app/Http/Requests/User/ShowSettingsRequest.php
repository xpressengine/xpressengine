<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\User\UserHandler;

final class ShowSettingsRequest extends FormRequest
{
    public readonly array $sections;

    protected function prepareForValidation(): void
    {
        $this->sections = UserHandler::getSettingsSections();

        if (! isset($this->sections[$this->route('section', 'settings')])) {
            throw new NotFoundHttpException();
        }
    }
}
