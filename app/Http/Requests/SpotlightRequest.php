<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\UserInterface;

class SpotlightRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof UserInterface, 401);

        return $user->isManager();
    }

    protected function failedAuthorization(): void
    {
        throw new AccessDeniedHttpException();
    }
}
