<?php

declare(strict_types=1);

namespace Xpressengine\Foundation\Operations;

/** Operation diagnostics shared by the CLI and the localized web UI. */
enum OperationDiagnostic: string
{
    case StateCorrupt = 'State is unreadable or corrupt. Preserve it and check storage permissions; recovery is refused.';
    case NoRecord = 'No operation has been recorded.';
    case AlreadyRecovered = 'Already recovered. Review the cause before starting a new operation.';
    case WorkerRunning = 'The process is still running. A time limit is not proof of termination.';
    case WorkerUnconfirmed = 'Process termination cannot be confirmed. Check the worker host and preserve the state.';
    case NotRecoverable = 'Only ended failed or expired operations can be recovered.';
    case OwnerUnverified = 'The operation has no verifiable owner.';
    case OwnerChanged = 'The operation was changed by another process. Refresh its status.';
    case WorkerLeaseUnconfirmed = 'The process is running or its ownership cannot be confirmed.';
    case BackupCreateFailed = 'Cannot create the recovery backup. State was not changed.';
    case BackupWriteFailed = 'Cannot write the recovery backup. State was not changed.';
    case LogOwnerChanged = 'The operation changed. Refresh its status before reading the log.';
    case LogMissing = 'The operation log is missing or outside the log directory.';
    case LogUnreadable = 'The operation log is not readable. Check storage permissions.';
    case LogReadFailed = 'Cannot read the operation log.';
}
