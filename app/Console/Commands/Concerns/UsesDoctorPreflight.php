<?php

/**
 * Trait UsesDoctorPreflight
 *
 * @category    Console
 * @package     App\Console\Commands\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Concerns;

use RuntimeException;
use Xpressengine\Doctor\Diagnostics\Doctor;
use Xpressengine\Doctor\Diagnostics\DoctorCheck;
use Xpressengine\Doctor\Diagnostics\DoctorReport;

/**
 * Trait UsesDoctorPreflight
 *
 * @category    Console
 * @package     App\Console\Commands\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait UsesDoctorPreflight
{
    protected function runDoctorPreflight(
        bool $checkDatabase,
        string $failureMessage,
        bool $checkPluginRepository = false,
        bool $checkReleaseServer = false,
        bool $checkDiskSpace = false,
        bool $checkDatabaseEngine = false,
        array $additionalDiskPaths = [],
        bool $throwOnFailure = true,
    ): bool {
        $doctorReport = $this->laravel->make(Doctor::class)->inspect(
            checkDatabase: $checkDatabase,
            checkPluginRepository: $checkPluginRepository,
            checkReleaseServer: $checkReleaseServer,
            checkDiskSpace: $checkDiskSpace,
            checkDatabaseEngine: $checkDatabaseEngine,
            additionalDiskPaths: $additionalDiskPaths,
        );

        $this->renderDoctorPreflightReport($doctorReport);

        if (! $doctorReport->hasErrors()) {
            return true;
        }

        if ($throwOnFailure) {
            // A preflight may run before this command owns an operation.
            // The operation runner, not this concern, records owned failures.
            throw new RuntimeException($failureMessage);
        }

        $this->error($failureMessage);

        return false;
    }

    protected function renderDoctorPreflightReport(DoctorReport $doctorReport): void
    {
        $this->table(
            [
                'Status',
                'Check',
                'Detail',
                'Recommendation',
            ],
            array_map(
                static fn (DoctorCheck $doctorCheck): array => [
                    $doctorCheck->status->label(),
                    $doctorCheck->name,
                    $doctorCheck->detail,
                    $doctorCheck->recommendation ?? '',
                ],
                $doctorReport->checks(),
            ),
        );

        $summary = $doctorReport->summary();
        $this->line(sprintf(
            'Doctor summary: %d ok, %d warning, %d error, %d skipped',
            $summary['ok'],
            $summary['warning'],
            $summary['error'],
            $summary['skipped'],
        ));
    }
}
