<?php

/**
 * Class OperationResetCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Operation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Operation;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;
use Xpressengine\Foundation\Operator;
use Xpressengine\Support\LogMasker;

/**
 * Class OperationResetCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Operation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('xe:operation:reset {id? : Expected current operation ID} {--force : Skip confirmation only, never safety checks}')]
#[Description('Archive and recover a failed, expired or interrupted operation without restarting it')]
final class OperationResetCommand extends Command
{
    /**
     * 작업 소유자와 복구 가능 여부를 확인한 뒤 상태를 백업하고 잠금을 해제한다.
     */
    public function handle(Operator $operator): int
    {
        $status = $operator->status();
        $id = $this->argument('id') ?? $status['id'];

        if ($id !== $status['id']) {
            $this->error(
                'The operation owner changed. Refresh status.',
            );

            return self::FAILURE;
        }

        if (! $status['recoverable']) {
            $this->error(
                $status['recovery_reason'],
            );

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirmRecovery($id)) {
            $this->warn(
                'Recovery canceled. State was not changed. Use --force only to skip this confirmation.',
            );

            return self::FAILURE;
        }

        try {
            $backup = $operator->recover($id);
        } catch (Throwable $e) {
            $this->error(
                LogMasker::mask($e->getMessage()),
            );

            return self::FAILURE;
        }

        $this->info(
            'Recovered without restarting. Original state backup: '.$backup,
        );

        $this->line(
            'The original log is unchanged. Review the cause and existing update resume requirements before retrying.',
        );

        return self::SUCCESS;
    }

    /**
     * 대화형 터미널에서만 복구 동의를 받는다.
     */
    private function confirmRecovery(string $id): bool
    {
        if (! $this->input->isInteractive()) {
            return false;
        }

        return $this->confirm(
            'Archive and unlock operation '.$id.'? This does not restart it.',
        );
    }
}
