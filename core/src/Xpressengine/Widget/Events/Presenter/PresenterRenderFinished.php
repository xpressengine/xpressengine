<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\Widget\Events\Presenter;

class PresenterRenderFinished
{
    public function __construct(public string $presenterClass, public string $content)
    {
    }
}
