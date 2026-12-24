<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Xpressengine\Config\ConfigManager;
use Xpressengine\User\UserHandler;

trait HasUserFields
{
    private function userFieldRules(UserHandler $handler): array
    {
        $rules = [];

        if (app(ConfigManager::class)->getVal('user.register.use_display_name') === true) {
            $rules['display_name'] = [
                'required',
            ];
        }

        if ($handler->isUseLoginId() === true) {
            $rules['login_id'] = [
                'required',
                'login_id',
            ];
        }

        return $rules;
    }

    public function userData(): array
    {
        // The user handler also consumes configured dynamic fields and file operations.
        return $this->validated() + $this->except('_token');
    }
}
