<?php

declare(strict_types=1);

use Xpressengine\Foundation\Operations\OperationDiagnostic;

return [
    'status' => 'Operation status',
    'refreshHint' => 'Refreshing status does not release the lock or restart the operation. Exceeding the time limit does not prove the process has ended.',
    'idType' => 'Operation ID / type',
    'statusProcess' => 'Operation status / process state',
    'workerHostPid' => 'Worker host / PID',
    'elapsedSeconds' => 'Elapsed time (seconds)',
    'lastError' => 'Last error',
    'refresh' => 'Refresh status',
    'toggleLog' => 'Show / hide masked log',
    'recover' => 'Recover ended operation',
    'retry' => 'Review core update and retry',
    'cliHint' => 'To diagnose from the command line, run :status, then :log. Recovery and retry are separate actions.',
    'type' => [
        'core' => 'Core',
        'plugin' => 'Plugin',
        'private' => 'Private package',
    ],
    'state' => [
        'ready' => 'Pending',
        'running' => 'Running',
        'succeed' => 'Succeeded',
        'failed' => 'Failed',
        'interrupted' => 'Interrupted',
        'expired' => 'Time limit exceeded',
        'ended' => 'Ended',
        'unknown' => 'Unknown',
    ],
    'lookupFailed' => 'Status lookup failed',
    'interruptedHint' => 'The worker exited without recording a result. The operation remains locked. Review the operation ID and log before recovery.',
    'expiredHint' => 'The time limit was exceeded. Confirm that the process has ended before recovering the operation.',
    'noError' => 'No error was recorded. Check the log if the process ended unexpectedly.',
    'recoverable' => 'The process has ended. Recovery backs up the original state and releases the lock without restarting the operation.',
    'retryUnavailable' => 'Retry is separate from recovery. Review the cause and installed packages. To resume a core update, the matching local release must be newer than the installed version.',
    'retryAvailable' => 'Review the core update options before resuming with the matching local release.',
    'logTruncated' => 'Showing the final 256 KiB. The original log is preserved.',
    'unexpectedProgress' => 'The progress response was unexpected, so the operation state is unknown. Refresh status or use the command line. No recovery was performed.',
    'progressFailed' => 'Could not fetch the operation status. This does not mean the operation failed. Showing the last known state and trying again in 3 seconds. You can also refresh status or use the command line.',
    'confirmRecovery' => 'Back up and recover operation :id? The operation will not restart.',
    'backup' => 'Backup: :backup',
    'recoveryUnconfirmed' => 'Recovery could not be confirmed. Refresh status before taking further action. Do not restart the operation or delete state files.',
    'recovered' => 'The operation was recovered but not restarted. Review the cause before retrying.',
    'logStateInvalid' => 'Resolve the operation state issue before reading the log.',
    'diagnostic' => array_column(OperationDiagnostic::cases(), 'value', 'name'),
];
