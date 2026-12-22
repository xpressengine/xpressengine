<?php

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use App\Http\Requests\Concerns\PermissionGrantRequest;

final class EditorPermissionRequest extends PermissionGrantRequest
{
    public const array ABILITIES = [
        'html',
        'tool',
        'upload',
        'download',
    ];
}
