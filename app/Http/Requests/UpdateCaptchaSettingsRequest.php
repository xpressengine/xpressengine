<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Captcha\Services\CaptchaSettingsService;

final class UpdateCaptchaSettingsRequest extends FormRequest
{
    public function rules(CaptchaSettingsService $captchaSettingsService): array
    {
        return $captchaSettingsService->validationRules();
    }
}
