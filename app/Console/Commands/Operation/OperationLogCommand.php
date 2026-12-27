<?php

/**
 * Class OperationLogCommand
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
use Symfony\Component\Console\Output\OutputInterface;
use Xpressengine\Foundation\Operator;

/**
 * Class OperationLogCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Operation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('xe:operation:log {id? : Expected current operation ID}')]
#[Description('Read the current operation log as masked text')]
final class OperationLogCommand extends Command
{
    public function handle(Operator $operator): int
    {
        $status = $operator->status();

        if ($status['diagnostic']) {
            $this->error(
                $status['recovery_reason'],
            );

            return self::FAILURE;
        }

        $log = $operator->readLog(
            id: $this->argument('id') ?? $status['id'],
            storagePath: storage_path(),
        );

        if ($log['error'] !== null) {
            $this->error($log['error']);

            return self::FAILURE;
        }

        if ($log['truncated']) {
            $this->warn(
                'Showing the final 256 KiB (first partial line omitted). The original log is unchanged.',
            );
        }

        $this->output->writeln(
            $log['text'],
            type: OutputInterface::OUTPUT_RAW,
        );

        return self::SUCCESS;
    }
}
