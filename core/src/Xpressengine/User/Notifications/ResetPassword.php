<?php

/**
 * Class ResetPassword
 *
 * @category    User
 * @package     Xpressengine\User\Notifications
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Notifications;

use SensitiveParameter;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Support\CustomizableMailNotification;

/**
 * Class ResetPassword
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ResetPassword extends CustomizableMailNotification
{
    /**
     * The password reset token.
     *
     * @var string
     */
    public $token;

    /**
     * Create a notification instance.
     *
     * @param string $token password reset token
     */
    public function __construct(#[SensitiveParameter] $token)
    {
        $this->token = $token;
    }

    /**
     * Get the default view name.
     *
     * @return string
     */
    public function getDefaultView()
    {
        return 'emails.password';
    }

    /**
     * Get the default subject for message.
     *
     * @param mixed $notifiable notifiable
     *
     * @return string
     */
    public function getDefaultSubject($notifiable)
    {
        return xe_trans(app(SiteHandler::class)->getSiteConfig()->get('site_title')).' '.xe_trans('xe::linkForPasswordReset');
    }

    /**
     * Get data for message
     *
     * @param mixed $notifiable notifiable
     *
     * @return array
     */
    protected function getData($notifiable)
    {
        return [
            'token' => $this->token,
            'user' => $notifiable,
        ];
    }
}
