<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use App\Http\Requests\Concerns\PermissionGrantRequest;
use Xpressengine\Menu\MenuHandler;

final class MenuPermissionRequest extends PermissionGrantRequest
{
    public const array ABILITIES = [
        MenuHandler::ACCESS,
        MenuHandler::VISIBLE,
    ];
}
