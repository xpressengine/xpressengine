<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\Widget\Events\Presenter;

class ContainerContentElementCreated
{
    public function __construct(public string $presenterClass, public \Xpressengine\UIObject\Element $element, public array $options)
    {
    }
}
