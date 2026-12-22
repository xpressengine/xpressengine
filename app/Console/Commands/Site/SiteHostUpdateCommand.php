<?php

/**
 * SiteHostUpdateCommand.php
 *
 * PHP version 7
 *
 * @category    Command
 * @package     App\Console\Commands\Site
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Console\Commands\Site;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Input\InputOption;
use Xpressengine\Site\SiteHandler;

/**
 * 사이트 키에 연결된 host 정보를 갱신한다.
 *
 * [책임과 범위]
 * - 명령 입력으로 받은 siteKey에 해당하는 사이트 정보를 조회한다.
 * - host 형식을 검증한 뒤 SiteHandler에 갱신을 위임한다.
 *
 * @category    Command
 * @package     App\Console\Commands\Site
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class SiteHostUpdateCommand extends Command
{
    protected $name = 'site:host-update';

    /**
     * Artisan 명령어 목록에 표시할 설명이다.
     *
     * @var string
     */
    protected $description = 'Update site host information';

    /**
     * 사이트 조회와 갱신을 담당한다.
     *
     * @var SiteHandler
     */
    private $siteHandler;

    /**
     * 사이트 host 갱신 명령에 필요한 의존성을 초기화한다.
     */
    public function __construct(SiteHandler $siteHandler)
    {
        parent::__construct();

        $this->siteHandler = $siteHandler;
    }

    /**
     * 선택한 사이트의 host 정보를 검증 후 갱신한다.
     *
     * @return int
     */
    public function handle()
    {
        $siteKey = $this->getSiteKeyOption();

        if ($siteKey === '') {
            $this->error('The site key must not be empty.');

            return 1;
        }

        $host = $this->getHostOption();

        try {
            $host = $this->validateHost($host);
        } catch (InvalidArgumentException $e) {
            $this->error(
                "{$host} is incorrect host format. ex) example.com ",
            );

            return 1;
        }

        $site = $this->siteHandler->find($siteKey);

        if ($site === null) {
            $this->error(
                "Cannot find site information. (find key :{$siteKey})",
            );

            return 1;
        }

        $this->siteHandler->update($site, [
            'host' => $host,
        ]);

        $this->comment($this->description);

        return 0;
    }

    protected function getOptions(): array
    {
        return [
            [
                'siteKey',
                null,
                InputOption::VALUE_REQUIRED,
                'Site key',
                'default',
            ],
            [
                'host',
                null,
                InputOption::VALUE_REQUIRED,
                'Host information to be changed',
            ],
        ];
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
            && preg_match("/^[^\.]{1,63}(\.[^\.]{1,63})*$/", $host)
        ) {
            return $host;
        }

        throw new InvalidArgumentException;
    }
}
