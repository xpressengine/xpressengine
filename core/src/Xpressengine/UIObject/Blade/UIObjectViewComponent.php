<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\UIObject\Blade;

use Illuminate\Support\Str;
use Illuminate\View\Component;

class UIObjectViewComponent extends Component
{
    public function uiObjectAlias(): string
    {
        $name = (string) $this->componentName;
        if (str_contains($name, '::')) {
            $name = Str::after($name, '::');
        } elseif (str_starts_with($name, 'uio-')) {
            $name = substr($name, 4);
        }

        return Str::camel($name);
    }

    public function uiObjectArguments($slot = null): array
    {
        return (new UIObjectAttributeBag($this->attributes->getAttributes()))->toArguments($slot);
    }

    public function render(): string
    {
        // Only this trusted template is compiled; generated UIObject HTML is emitted at runtime.
        return '{!! $renderUiObject($attributes, $slot ?? null, $__laravel_slots ?? []) !!}';
    }

    public function renderUiObject($attributes, $slot = null, array $namedSlots = []): string
    {
        $arguments = (new UIObjectAttributeBag($attributes->getAttributes()))->toArguments($slot);
        foreach ($namedSlots as $name => $namedSlot) {
            if ($name !== '__default') {
                $arguments[$name] = $namedSlot;
            }
        }

        return (string) app('xe.uiobject')->create($this->uiObjectAlias(), $arguments)->render();
    }
}
