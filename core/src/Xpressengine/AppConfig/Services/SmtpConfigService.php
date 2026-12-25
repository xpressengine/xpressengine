<?php

/**
 * Class SmtpConfigService
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\AppConfig\Services;

use Xpressengine\AppConfig\Stores\SmtpConfigStore;

/**
 * Class SmtpConfigService
 *
 * SMTP 설정 판정 로직을 외부 계층에 노출하는 서비스 경계다.
 *
 * - 호출부가 Store 구현 세부를 알지 않도록 판정 진입점을 제공한다.
 * - 실제 mail 설정 판정은 SmtpConfigStore에 위임한다.
 * - 설정 저장이나 조작은 수행하지 않는다.
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SmtpConfigService
{
    public function __construct(
        private SmtpConfigStore $smtpConfigStore,
    ) {
    }

    /**
     * 현재 mail 설정이 SMTP 등록 상태인지 판정한다.
     */
    public function isSmtpRegistered(): bool
    {
        return $this->smtpConfigStore->isSmtpRegistered();
    }
}
