<?php

/**
 * Enum OperationDiagnostic
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation\Operations;

/**
 * Enum OperationDiagnostic
 *
 * 명령줄과 관리자 화면에서 공통으로 사용하는 작업 진단 메시지.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum OperationDiagnostic: string
{
    case StateCorrupt = 'State is unreadable or corrupt. Preserve it and check storage permissions; recovery is refused.';
    case NoRecord = 'No operation has been recorded.';
    case AlreadyRecovered = 'Already recovered. Review the cause before starting a new operation.';
    case WorkerRunning = 'The process is still running. A time limit is not proof of termination.';
    case WorkerUnconfirmed = 'Process termination cannot be confirmed. Check the worker host and preserve the state.';
    case NotRecoverable = 'Only failed, expired or interrupted operations with a confirmed process exit can be recovered.';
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
