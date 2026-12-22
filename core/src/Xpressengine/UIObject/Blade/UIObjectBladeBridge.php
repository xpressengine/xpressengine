<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\UIObject\Blade;

use Illuminate\Support\Str;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\DynamicComponent;
use Xpressengine\UIObject\Events\UIObjectAliasRegistered;

class UIObjectBladeBridge
{
    public function __construct(private BladeCompiler $blade)
    {
    }

    public function subscribe($dispatcher): array
    {
        return [UIObjectAliasRegistered::class => 'bridgeAliasToBlade'];
    }

    public function bridgeAliasToBlade(UIObjectAliasRegistered $event): void
    {
        $this->registerAlias($event->alias);
    }

    public function registerAliases(array $aliases): void
    {
        foreach (array_keys($aliases) as $alias) {
            $this->registerAlias($alias);
        }
    }

    public function registerAlias(string $alias): void
    {
        $alias = trim($alias);
        if ($alias === '') {
            return;
        }
        if (!array_key_exists('dynamic-component', $this->blade->getClassComponentAliases())) {
            $this->blade->component(DynamicComponent::class, 'dynamic-component');
        }
        $alias = Str::kebab($alias);
        $this->blade->component(UIObjectViewComponent::class, 'uio-'.$alias);
        $this->blade->component(UIObjectViewComponent::class, 'uio::'.$alias);
    }
}
