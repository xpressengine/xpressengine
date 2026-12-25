<?php

/**
 * Class OperationStatusCommand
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
use Illuminate\Support\Arr;
use Xpressengine\Foundation\Operator;

/**
 * Class OperationStatusCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Operation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('xe:operation:status')]
#[Description('Diagnose the current operation without changing its state or lock')]
final class OperationStatusCommand extends Command
{
    /**
     * 작업 상태와 후속 조치를 출력한다. 상태 조회가 실패하면 오류 코드를 반환한다.
     */
    public function handle(Operator $operator): int
    {
        $status = $operator->status();

        $this->displayOperationStatus($status);

        if ($status['diagnostic']) {
            $this->error(
                'Status lookup failed. This does not mean the operation failed. Preserve the state file.',
            );

            return self::FAILURE;
        }

        if ($status['status'] === 'interrupted') {
            $this->warn(
                'The worker exited without recording a result. The operation remains locked.',
            );
        }

        $this->line(
            'Read the masked log: php artisan xe:operation:log',
        );

        if ($status['recoverable']) {
            $this->line(
                'After reviewing the log, recover this owner: php artisan xe:operation:reset '.$status['id'],
            );

            $this->line(
                'Recovery does not restart the operation. Check the result before retrying.',
            );
        } elseif ($status['locked']) {
            $this->line(
                'Do not remove state files. Check the worker and refresh status before recovery.',
            );
        }

        return self::SUCCESS;
    }

    /**
     * 작업 상태를 표로 출력한다.
     *
     * @param  array<string, mixed>  $status
     */
    private function displayOperationStatus(array $status): void
    {
        $fields = [
            'id',
            'type',
            'status',

            'process',
            'host',
            'pid',
            'locked',
            'expired',

            'started_at',
            'elapsed_seconds',
            'completed_at',

            'last_error',
            'log_path',

            'recoverable',
            'recovery_reason',
        ];

        $rows = [];

        foreach (Arr::only($status, $fields) as $key => $value) {
            $rows[] = [
                $key,
                match ($value) {
                    true => 'yes',
                    false => 'no',
                    null => '-',
                    default => $value,
                },
            ];
        }

        $this->table(
            ['Field', 'Value'],
            $rows,
        );
    }
}
