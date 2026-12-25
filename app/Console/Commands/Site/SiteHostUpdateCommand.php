<?php

/**
 * Class SiteHostUpdateCommand
 *
 * @category    Command
 * @package     App\Console\Commands\Site
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Site;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Xpressengine\Site\SiteHandler;

/**
 * Class SiteHostUpdateCommand
 *
 * 사이트 키에 연결된 host 정보를 갱신한다.
 *
 * @category    Command
 * @package     App\Console\Commands\Site
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('site:host-update
    {--siteKey=default : Site key}
    {--host= : Host information to be changed}')]
#[Description('Update site host information')]
final class SiteHostUpdateCommand extends Command
{
    /**
     * 사이트 host 갱신 명령에 필요한 의존성을 초기화한다.
     */
    public function __construct(
        /**
         * 사이트 조회와 갱신을 담당한다.
         */
        private SiteHandler $siteHandler,
    ) {
        parent::__construct();
    }

    /**
     * 선택한 사이트의 host 정보를 검증 후 갱신한다.
     */
    public function handle(): int
    {
        $siteKey = $this->getSiteKeyOption();

        if ($siteKey === '') {
            $this->components->error(
                'The site key must not be empty.',
            );

            return self::FAILURE;
        }

        $host = $this->getHostOption();

        try {
            $host = $this->validateHost($host);

        } catch (InvalidArgumentException) {

            $this->components->error(
                "{$host} is incorrect host format. ex) example.com ",
            );

            return self::FAILURE;
        }

        $site = $this->siteHandler->find(
            $siteKey,
        );

        if ($site === null) {
            $this->components->error(
                "Cannot find site information. (find key :{$siteKey})",
            );

            return self::FAILURE;
        }

        $this->components->task(
            'Update site host',
            fn () => $this->siteHandler->update($site, [
                'host' => $host,
            ]),
        );

        $this->components->info(
            $this->description,
        );

        return self::SUCCESS;
    }

    /**
     * 명령 입력에서 사이트 식별자를 조회한다.
     */
    private function getSiteKeyOption(): string
    {
        return (string) $this->option('siteKey');
    }

    /**
     * 명령 입력에서 변경할 host 값을 조회한다.
     */
    private function getHostOption(): string
    {
        return (string) $this->option('host');
    }

    /**
     * 저장 가능한 도메인 host 형식인지 검증한다.
     *
     * @throws InvalidArgumentException host 형식이 유효하지 않을 때 발생한다.
     */
    private function validateHost(string $host): string
    {
        // 도메인 라벨 문자, 전체 길이, 라벨별 길이를 분리해 검증한다.
        if (
            preg_match("/^([a-z\d](-*[a-z\d])*)(\.([a-z\d](-*[a-z\d])*))*$/i", $host)
            && preg_match('/^.{1,253}$/', $host)
            && preg_match("/^[^.]{1,63}(\.[^.]{1,63})*$/", $host)
        ) {
            return $host;
        }

        throw new InvalidArgumentException();
    }
}
