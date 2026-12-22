<?php

/**
 * Class TrashCleanCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Trash
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Trash;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Xpressengine\Trash\TrashManager;

/**
 * 등록된 휴지통 구현체의 정리 작업을 실행한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Trash
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('trash:clean
    {names? : Names of Recycle bin. It is possible to specify multiple names, separated by commas.}')]
#[Description('Clean up the recycle bin.')]
final class TrashCleanCommand extends Command
{


    /**
     * 등록된 휴지통 구현체 조회와 정리 실행을 담당한다.
     *
     * @var TrashManager
     */
    private TrashManager $trashManager;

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
     */
    public function handle(): int
    {
        $recycleBins = $this->resolveRecycleBins();

        $this->components->info('Clean up the recycle bin below.');
        $this->displayRecycleBins($recycleBins);

        if ($this->confirm('This action can not be undone. Do you want to continue? [yes|no]') === false) {
            $this->components->error(
                'canceled',
            );

            return self::SUCCESS;
        }

        $this->components->task(
            'Clean recycle bins',
            fn () => $this->trashManager->clean($recycleBins),
        );

        return self::SUCCESS;
    }

    /**
     * 명령 인자로 제한된 휴지통 목록을 해석한다.
     *
     * names 인자가 없으면 등록된 전체 휴지통을 대상으로 삼고,
     * 값이 있으면 쉼표로 구분된 이름만 TrashManager에서 조회한다.
     *
     * @return array
     * @noinspection DuplicatedCode
     */
    private function resolveRecycleBins(): array
    {
        $recycleBins = $this->resolveRecycleBinsByNames(
            $this->getNamesArgument(),
        );

        if (blank($recycleBins)) {
            $this->components->error('There is no recycle bin to be processed.');
        }

        return $recycleBins;
    }

    /**
     * 이름 인자가 있으면 해당 휴지통만, 없으면 등록된 전체 휴지통을 반환한다.
     */
    private function resolveRecycleBinsByNames(?string $names): array
    {
        if ($names === null) {
            return $this->trashManager->bins();
        }

        return array_map(
            fn (string $name) => $this->trashManager->get($name),
            explode(',', $names),
        );
    }

    /**
     * 명령 입력에서 정리할 휴지통 이름 목록을 분리해 조회한다.
     */
    private function getNamesArgument(): ?string
    {
        $names = $this->argument('names');

        return $names === null ? null : (string) $names;
    }

    /**
     * 비우기 전에 사용자가 검토할 수 있도록 대상 휴지통의 요약 정보를 출력한다.
     *
     * @param array $recycleBins recycle bin classes
     * @return void
     */
    private function displayRecycleBins(array $recycleBins): void
    {
        // 정리 대상 휴지통의 이름과 요약을 같은 열 기준으로 검토할 수 있게 출력한다.
        $this->table(
            [
                'Name',
                'Summary',
            ],
            array_map(
                fn ($recycleBin): array => [
                    $recycleBin::name(),
                    $recycleBin::summary(),
                ],
                $recycleBins,
            ),
        );
    }
}
