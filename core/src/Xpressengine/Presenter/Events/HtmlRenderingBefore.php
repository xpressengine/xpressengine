<?php

/**
 * @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 */

namespace Xpressengine\Presenter\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HtmlRenderingBefore
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public string $view, public ?string $skinTargetId)
    {
    }
}
