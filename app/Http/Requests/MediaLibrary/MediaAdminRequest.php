<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\User\Models\User;

abstract class MediaAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            throw new HttpException(401, xe_trans('xe::msgNotPermitted'));
        }
        if (! $user->isAdmin()) {
            throw new HttpException(403, xe_trans('xe::msgNotPermitted'));
        }

        return true;
    }
}
