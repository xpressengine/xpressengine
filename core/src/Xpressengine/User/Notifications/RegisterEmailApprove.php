<?php

/**
 * Class RegisterEmailApprove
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
use Xpressengine\User\EmailInterface;

/**
 * Class RegisterEmailApprove
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RegisterEmailApprove extends CustomizableMailNotification
{
    public $mail;

    public $token;

    public function __construct(
        EmailInterface $mail,
        #[SensitiveParameter]
        $token,
    ) {
        $this->mail = $mail;
        $this->token = $token;
    }

    public function getDefaultView()
    {
        return 'emails.register_email_approve';
    }

    public function getDefaultSubject($notifiable)
    {
        return sprintf(
            '[%s] %s',
            xe_trans(app(SiteHandler::class)->getSiteConfig()->get('site_title')),
            xe_trans('xe::emailConfirm'),
        );
    }

    protected function getData($notifiable)
    {
        return [
            'mail' => $this->mail,
            'token' => $this->token,
        ];
    }
}
