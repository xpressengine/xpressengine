<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\User\UserHandler;

final class StoreUserRequest extends FormRequest
{
    use HasUserFields;

    public function rules(UserHandler $handler): array
    {
        return  [
            'email' => [
                'email',
                'required',
            ],
            'password' => [
                'required',
                'xe_password',
            ],
        ] + $this->userFieldRules($handler);
    }
}
