<?php

/**
 * Class UserPasswordResettingEvent
 *
 * @category    Events
 * @package     App\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Events;

use SensitiveParameter;

/**
 * Class UserPasswordResettingEvent
 *
 * @category    Events
 * @package     App\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UserPasswordResettingEvent
{
    public $credentials;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(#[SensitiveParameter] $credentials)
    {
        $this->credentials = $credentials;
    }
}
