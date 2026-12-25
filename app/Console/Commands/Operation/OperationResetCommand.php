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
#[Description('Archive and recover an ended failed or expired operation without restarting it')]
final class OperationResetCommand extends Command
{
    public function handle(Operator $operator): int
    {
        $status = $operator->status();
        $id = $this->argument('id') ?? $status['id'];

        if (! $status['recoverable'] || $id !== $status['id']) {
            $this->error($id !== $status['id'] ? 'The operation owner changed. Refresh status.' : $status['recovery_reason']);

            return self::FAILURE;
        }

        if (
            ! $this->option('force')
            && (
                ! $this->input->isInteractive()
                || ! $this->confirm('Archive and unlock operation '.$id.'? This does not restart it.')
            )
        ) {
            $this->warn('Recovery canceled. State was not changed. Use --force only to skip this confirmation.');

            return self::FAILURE;
        }

        try {
            $backup = $operator->recover($id);
        } catch (Throwable $e) {
            $this->error(LogMasker::mask($e->getMessage()));

            return self::FAILURE;
        }

        $this->info('Recovered without restarting. Original state backup: '.$backup);
        $this->line('The original log is unchanged. Review the cause and existing update resume requirements before retrying.');

        return self::SUCCESS;
    }
}
