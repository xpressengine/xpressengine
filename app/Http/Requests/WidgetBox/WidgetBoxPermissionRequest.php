<?php

declare(strict_types=1);

namespace App\Http\Requests\WidgetBox;

use App\Http\Requests\PermissionGrantRequest;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;

final class WidgetBoxPermissionRequest extends PermissionGrantRequest
{
    public const array ABILITIES = [
        WidgetBoxPolicy::EDIT,
    ];
}
