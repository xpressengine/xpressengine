<?php

/**
 * Class SmtpConfigStore
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\AppConfig\Stores;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Class SmtpConfigStore
 *
 * mail 설정에서 SMTP 등록 상태를 판별한다.
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SmtpConfigStore
{
    /**
     * Laravel mailer 기본 선택 키.
     */
    private const string DEFAULT_MAILER_KEY = 'mail.default';

    /**
     * 레거시 mailer 기본 선택 키.
     */
    private const string LEGACY_MAILER_KEY = 'mail.driver';

    /**
     * 신규 SMTP 호스트 설정 키.
     */
    private const string SMTP_HOST_KEY = 'mail.mailers.smtp.host';

    /**
     * 신규 SMTP 사용자명 설정 키.
     */
    private const string SMTP_USERNAME_KEY = 'mail.mailers.smtp.username';

    /**
     * 레거시 SMTP 사용자명 설정 키.
     */
    private const string LEGACY_USERNAME_KEY = 'mail.username';

    /**
     * Mailgun 기본 호스트.
     *
     * 이 값은 환경 기본값으로 보고 사용자가 정의한 host로만 판정한다.
     */
    private const string MAILGUN_SMTP_HOST = 'smtp.mailgun.org';

    public function __construct(
        private ConfigRepository $configRepository,
    ) {
    }

    /**
     * 현재 mail 설정이 SMTP 등록 상태인지 판정한다.
     *
     * [판단 기준]
     * - 기본 메일러가 smtp가 아니더라도 host/username가 있으면 SMTP가 실제로 사용될 수 있는 후보가 될 수 있다.
     * - 신규/레거시 각각의 사용자명 설정 또는 커스텀 SMTP host 설정 여부를 모두 반영한다.
     */
    public function isSmtpRegistered(): bool
    {
        return ! $this->isDefaultMailerSmtp()
            || $this->hasCustomSmtpHost()
            || $this->hasSmtpUsername()
            || $this->hasLegacyMailUsername();
    }

    /**
     * 기본 메일러가 `smtp`인지 판별한다.
     *
     * - `mail.default` 키가 없을 경우 레거시 `mail.driver`로 fallback한다.
     *
     * @return bool 기본 메일러가 smtp이면 true
     */
    private function isDefaultMailerSmtp(): bool
    {
        $legacyMailer = $this->configRepository->get(
            key: self::LEGACY_MAILER_KEY,
        );

        $defaultMailer = $this->configRepository->get(
            key: self::DEFAULT_MAILER_KEY,
            default: $legacyMailer,
        );

        return $defaultMailer === 'smtp';
    }

    /**
     * SMTP host가 사용자 정의 값인지 확인한다.
     *
     * @return bool host가 빈 문자열이 아니고 기본 Mailgun host가 아니면 true
     */
    private function hasCustomSmtpHost(): bool
    {
        $host = $this->configRepository->get(
            self::SMTP_HOST_KEY,
        );

        return filled($host) && $host !== self::MAILGUN_SMTP_HOST;
    }

    /**
     * 신규 SMTP 설정 블록의 사용자명이 설정되어 있는지 확인한다.
     *
     * @return bool 설정된 사용자명 값이 빈 문자열이 아니면 true
     */
    private function hasSmtpUsername(): bool
    {
        $username = $this->configRepository->get(
            self::SMTP_USERNAME_KEY,
        );

        return filled($username);
    }

    /**
     * 레거시 `mail.username`에 값이 설정되어 있는지 확인한다.
     *
     * @return bool 설정된 레거시 사용자명 값이 빈 문자열이 아니면 true
     */
    private function hasLegacyMailUsername(): bool
    {
        $username = $this->configRepository->get(
            self::LEGACY_USERNAME_KEY,
        );

        return filled($username);
    }
}
