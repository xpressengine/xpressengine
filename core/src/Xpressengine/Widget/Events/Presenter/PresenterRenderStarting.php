<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\Widget\Events\Presenter;

class PresenterRenderStarting
{
    public function __construct(public string $presenterClass, public array $data, public array $options)
    {
    }
}
