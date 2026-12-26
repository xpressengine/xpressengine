<?php

/**
 * Class UserRetrievedEvent
 *
 * @category    User
 * @package     Xpressengine\User\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Events;

use SensitiveParameter;
use Xpressengine\User\Models\User;

/**
 * Class UserRetrievedEvent
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UserRetrievedEvent
{
    public $user;

    public $credentials;

    /**
     * UserRetrievedEvent constructor.
     * @param User|null $user user
     * @param array $credentials credentials
     */
    public function __construct(
        &$user,
        #[SensitiveParameter]
        $credentials,
    ) {
        $this->user = &$user;
        $this->credentials = $credentials;
    }
}
