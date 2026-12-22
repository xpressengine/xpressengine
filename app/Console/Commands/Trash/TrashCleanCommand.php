<?php
/**
 * TrashCleanCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Trash
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Console\Commands\Trash;

use Illuminate\Console\Command;
use Xpressengine\Trash\RecycleBinInterface;
use Xpressengine\Trash\TrashManager;

/**
 * 등록된 휴지통 구현체의 정리 작업을 실행한다.
 *
 * [책임과 범위]
 * - TrashManager에서 정리 대상 휴지통을 조회하고 실행 전에 요약 정보를 출력한다.
 * - 사용자의 확인을 받은 뒤에만 실제 clean 작업을 위임한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Trash
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class TrashCleanCommand extends Command
{
    /**
     * 휴지통 비우기에 필요한 인자를 한곳에서 선언한다.
     *
     * @var string
     */
    protected $signature = 'trash:clean
                        {names? : Names of Recycle bin. It is possible to specify multiple names, separated by commas.}';

    /**
     * Artisan 명령어 목록에 표시할 설명이다.
     *
     * @var string
     */
    protected $description = 'Clean up the recycle bin.';

    /**
     * 등록된 휴지통 구현체 조회와 정리 실행을 담당한다.
     *
     * @var TrashManager
     */
    private $trashManager;

    /**
     * 휴지통 비우기 명령에 필요한 의존성을 초기화한다.
     */
    public function __construct(TrashManager $trashManager)
    {
        parent::__construct();

        $this->trashManager = $trashManager;
    }

    /**
     * 대상 휴지통을 확인한 뒤 사용자의 승인 후 정리 작업을 실행한다.
     *
     * @return void
     */
    public function handle()
    {
        $bins = $this->resolveRecycleBins();

        $this->info('Clean up the recycle bin below.');
        $this->info('----------------------------------');
        $this->displayBins($bins);
        $this->info('----------------------------------');

        if ($this->confirm('This action can not be undone. Do you want to continue? [yes|no]') === false) {
            $this->error('canceled');

            return;
        }

        $this->trashManager->clean($bins);
    }

    /**
     * 비우기 전에 사용자가 검토할 수 있도록 대상 휴지통의 요약 정보를 출력한다.
     *
     * @param array $bins recycle bin classes
     * @return void
     */
    private function displayBins(array $bins): void
    {
        /** @var RecycleBinInterface $bin */
        foreach ($bins as $bin) {
            $this->info('    name: ' . $bin::name());
            $this->info('        summary: ' . $bin::summary());
        }
    }

    /**
     * 명령 인자로 제한된 휴지통 목록을 해석한다.
     *
     * names 인자가 없으면 등록된 전체 휴지통을 대상으로 삼고,
     * 값이 있으면 쉼표로 구분된 이름만 TrashManager에서 조회한다.
     *
     * @return array
     */
    private function resolveRecycleBins(): array
    {
        $names = $this->getNamesArgument();

        $bins = [];
        if ($names !== null) {
            foreach (explode(',', $names) as $name) {
                $bins[] = $this->trashManager->get($name);
            }
        } else {
            $bins = $this->trashManager->bins();
        }

        if (count($bins) == 0) {
            $this->error('There is no recycle bin to be processed.');
        }

        return $bins;
    }

    /**
     * 명령 입력에서 정리할 휴지통 이름 목록을 분리해 조회한다.
     */
    private function getNamesArgument(): ?string
    {
        $names = $this->argument('names');

        return $names === null ? null : (string) $names;
    }
}
