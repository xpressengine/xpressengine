<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Symfony\Component\HttpKernel\Exception\HttpException;

class MediaAdminRequest extends MediaUserRequest
{
    public function authorize(): bool
    {
        parent::authorize();

        if (! $this->currentUser->isAdmin()) {
            throw new HttpException(403, xe_trans('xe::msgNotPermitted'));
        }

        return true;
    }
}
