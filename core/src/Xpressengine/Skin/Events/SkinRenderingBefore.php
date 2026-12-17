<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\Skin\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Xpressengine\Skin\AbstractSkin;

class SkinRenderingBefore
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public AbstractSkin $skin)
    {
    }
}
