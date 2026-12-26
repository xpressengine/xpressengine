<?php

/**
 * Class RegisterConfirm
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
 * Class RegisterConfirm
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RegisterConfirm extends CustomizableMailNotification
{
    /**
     * The mail information for user.
     *
     * @var EmailInterface
     */
    public $mail;

    /**
     * The confirm token.
     *
     * @var string
     */
    public $token;

    /**
     * Create a notification instance.
     *
     * @param EmailInterface $mail mail instance
     * @param mixed $token confirm token
     */
    public function __construct(
        EmailInterface $mail,
        #[SensitiveParameter]
        $token,
    ) {
        $this->mail = $mail;
        $this->token = $token;
    }

    /**
     * Get the default view name.
     *
     * @return string
     */
    public function getDefaultView()
    {
        return 'emails.register';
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
        return xe_trans(app(SiteHandler::class)->getSiteConfig()->get('site_title')).' '.xe_trans('xe::emailConfirm');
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
            'mail' => $this->mail,
            'token' => $this->token,
        ];
    }
}
