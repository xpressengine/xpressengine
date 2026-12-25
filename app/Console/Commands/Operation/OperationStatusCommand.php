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
    public function handle(Operator $operator): int
    {
        $status = $operator->status();

        $this->table(
            [
                'Field',
                'Value',
            ],
            collect($status)->only([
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
            ])->map(fn ($value, $key) => [
                $key,
                is_bool($value) ? ($value ? 'yes' : 'no') : ($value ?? '-'),
            ])->values()->all(),
        );

        $this->line(
            'Read the masked log: php artisan xe:operation:log',
        );

        if ($status['recoverable']) {
            $this->line('Review the failure, then recover this owner: php artisan xe:operation:reset '.$status['id']);
        } else {
            $this->line('Do not remove state files. Refresh status after checking the worker and storage permissions.');
        }

        return $status['diagnostic'] ? self::FAILURE : self::SUCCESS;
    }
}
