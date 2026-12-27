<?php

/**
 * Class CoreUpdateRecovery
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Foundation\Operations\OperationId;

/**
 * Class CoreUpdateRecovery
 *
 * 중단된 코어 업데이트의 부팅 복구와 관리자 요청에 따른 의존성 복원을 담당한다.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CoreUpdateRecovery
{
    /**
     * @param string $root 프로젝트 루트 경로
     * @param string $storage 작업 상태와 잠금 파일을 보관하는 storage/app 경로
     */
    public function __construct(
        private readonly string $root,
        private readonly string $storage,
    ) {
    }

    /**
     * Composer를 불러오기 전에 PHP 기본 함수만으로 기존 vendor를 복원한다.
     */
    public function restoreMissingVendor(): void
    {
        $vendor = $this->root.'/vendor';
        $backupVendor = $this->root.'/vendor-old';

        $updateLock = @fopen($this->storage.'/core-update.lock', 'rb');
        $stateFile = null;

        try {
            if ($updateLock === false || ! flock($updateLock, LOCK_EX | LOCK_NB)) {
                return;
            }

            $id = stream_get_contents($updateLock);

            if (! OperationId::isValid($id)) {
                return;
            }

            $statePath = $this->storage.'/operations.json';
            $stateFile = @fopen($statePath, 'rb');

            if ($stateFile === false || ! flock($stateFile, LOCK_EX | LOCK_NB)) {
                return;
            }

            clearstatcache();

            if (! $this->isCurrentStateFile($stateFile, $statePath)) {
                return;
            }

            $state = json_decode(
                stream_get_contents($stateFile),
                associative: true,
            );

            if (! $this->matchesRunningUpdate($state, $id)) {
                return;
            }

            $vendorMissing = ! file_exists($vendor) && ! is_link($vendor);
            $backupAvailable = ! is_link($backupVendor) && is_file($backupVendor.'/autoload.php');

            if (! $vendorMissing || ! $backupAvailable) {
                return;
            }

            // 부팅만 복구한다. 작업 잠금은 관리자가 종료를 확인한 뒤 해제한다.
            if (! rename($backupVendor, $vendor)) {
                throw new RuntimeException(
                    'Failed to restore vendor-old.',
                );
            }
        } finally {
            foreach ([$stateFile, $updateLock] as $file) {
                if (is_resource($file)) {
                    fclose($file);
                }
            }
        }
    }

    /**
     * 상태 파일과 프로세스 잠금을 모두 확보한 뒤에만 호출한다.
     */
    public function recover(string $id): void
    {
        $workspace = $this->storage.'/update-'.$id;

        if (! is_dir($workspace)) {
            return;
        }

        if (
            is_link($workspace)
            || @file_get_contents($this->storage.'/core-update.lock') !== $id
        ) {
            throw new RuntimeException(
                'Cannot confirm the core update workspace owner.',
            );
        }

        $files = new Filesystem;

        $lockBackup = $workspace.'/previous.lock';

        if (is_file($lockBackup)) {
            $this->restoreDependencies($files, $lockBackup);
        }

        if (! $files->deleteDirectory($workspace)) {
            throw new RuntimeException(
                'Cannot remove the interrupted update workspace.',
            );
        }
    }

    /**
     * @param resource $stateFile
     */
    private function isCurrentStateFile($stateFile, string $path): bool
    {
        $snapshot = fstat($stateFile);
        $current = @stat($path);

        return $snapshot !== false
            && $current !== false
            && $snapshot['dev'] === $current['dev']
            && $snapshot['ino'] === $current['ino'];
    }

    /**
     * 코어 작업과 실행 프로세스가 모두 업데이트 잠금의 소유자와 일치하는지 확인한다.
     */
    private function matchesRunningUpdate(mixed $data, string $id): bool
    {
        $core = $data['operations']['core'] ?? [];

        return ($data['type'] ?? null) === 'core'
            && ($data['lock'] ?? null) === true
            && ($data['id'] ?? null) === $id
            && ($core['process']['id'] ?? null) === $id
            && ($core['status'] ?? null) === 'running';
    }

    /**
     * 기존 vendor와 composer.lock을 복원한 뒤 중단된 업데이트의 임시 의존성을 제거한다.
     */
    private function restoreDependencies(Filesystem $files, string $lockBackup): void
    {
        $vendor = $this->root.'/vendor';
        $backupVendor = $this->root.'/vendor-old';
        $stagedVendor = $this->root.'/vendor-new';

        if (is_dir($backupVendor)) {
            if (is_dir($vendor) && ! $files->moveDirectory($vendor, $stagedVendor)) {
                throw new RuntimeException(
                    'Cannot move the interrupted vendor directory.',
                );
            }

            if (! $files->moveDirectory($backupVendor, $vendor)) {
                throw new RuntimeException(
                    'Cannot restore vendor-old.',
                );
            }
        }

        $files->replace(
            $this->root.'/composer.lock',
            $files->get($lockBackup),
        );

        if (is_dir($stagedVendor) && ! $files->deleteDirectory($stagedVendor)) {
            throw new RuntimeException(
                'Cannot remove the interrupted vendor directory.',
            );
        }
    }
}
