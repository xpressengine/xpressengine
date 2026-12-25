<?php

/**
 * Class UpdateController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use App\Http\Requests\CoreUpdateRequest;
use App\Http\Requests\RecoverOperationRequest;
use ErrorException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Throwable;
use Xpressengine\Doctor\Diagnostics\Doctor;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\Operations\CoreOperation;
use Xpressengine\Foundation\Operations\OperationDiagnostic;
use Xpressengine\Foundation\Operations\OperationErrorClassifier;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\LogMasker;

/**
 * Class UpdateController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateController extends Controller
{
    use ArtisanBackgroundHelper;

    /**
     * Show core status.
     *
     * @param PluginHandler $handler PluginHandler
     * @param PluginProvider $provider PluginProvider
     */
    public function show(
        Operator $operator,
        ReleaseProvider $releaseProvider,
        PluginHandler $handler,
        PluginProvider $provider,
    ): Presentable|RedirectResponse {
        if ($operator->isInProgress()) {
            return redirect()->route('settings.operation.index');
        }

        $installedVersion = app(Application::class)->getInstalledVersion();
        $core = $releaseProvider->getCoreUpdateStatus($installedVersion);

        $useCoreWebUpdate = config('xe.settings.use_core_web_update');

        $collection = $handler->getAllPlugins(
            refresh: true,
        );

        $fetched = $collection->fetchByInstallType(
            installType: 'fetched',
        );

        try {
            if ($fetched) {
                $provider->sync($fetched);
            }
            $plugins = array_where($fetched, function ($plugin) {
                return $plugin->hasUpdate();
            });
        } catch (GuzzleException) {
            // A store outage must not hide the core status.
            $plugins = null;
        }

        $available = extension_loaded('curl') || ini_get('allow_url_fopen');

        $operation = $operator->getOperation(Operator::TYPE_CORE);

        return XePresenter::make(
            'update.show',
            $core + [
                'installedVersion' => $installedVersion,
                'localUpdateAvailable' => $core['coreStatus'] !== 'conflict'
                    && version_compare($installedVersion, __XE_VERSION__, '<'),
                'plugins' => $plugins,
                'available' => $available,
                'operation' => $operation,
                'useCoreWebUpdate' => $useCoreWebUpdate,
            ],
        );
    }

    public function update(
        CoreUpdateRequest $request,
        Operator $operator,
        ReleaseProvider $releaseProvider
    ): RedirectResponse {
        $version = $request->version();
        $usesLocalRelease = $version === __XE_VERSION__;

        if (! $usesLocalRelease) {
            try {
                $listed = ! $request->shouldSkipDownload()
                    && version_compare($version, __XE_VERSION__, '>')
                    && in_array($version, $releaseProvider->coreVersions(), true);
            } catch (GuzzleException|RuntimeException) {
                return back()->with('alert', [
                    'type' => 'danger',
                    'message' => xe_trans('xe::coreReleaseCheckFailed'),
                ]);
            }

            if (! $listed) {
                return back()->with('alert', [
                    'type' => 'danger',
                    'message' => xe_trans('xe::unknownVersion', ['ver' => $version]),
                ]);
            }
        }

        $this->runArtisanOperation($operator->setCoreMode(false), 'xe:update', [
            'version' => $version,
            '--skip-download' => $usesLocalRelease,
            '--skip-composer' => $usesLocalRelease && $request->shouldSkipComposer(),
            '--no-interaction' => true,
        ]);

        return redirect()->route('settings.operation.index')->with(
            'alert',
            [
                'type' => 'success',
                'message' => xe_trans('xe::startUpdate'),
            ],
        );
    }

    /**
     * Show current status of operation.
     *
     * @param Operator $operator Operator instance
     * @return Presentable|RedirectResponse
     *
     * @noinspection PhpUnused
     */
    public function showOperation(Operator $operator)
    {
        $status = $operator->status();

        if (
            ! $status['diagnostic']
            && $status['process'] !== 'running'
            && (
                $status['status'] === 'succeed'
                || $status['type'] === null
            )
        ) {
            return redirect()->to($this->resolveOperationDoneRoute($operator));
        }

        return XePresenter::make(
            'update.operation',
            ['status' => $this->localizeOperationStatus($status)]
        );
    }

    /**
     * Archive and recover a terminated operation without restarting it.
     *
     * @noinspection PhpUnused
     */
    public function recoverOperation(RecoverOperationRequest $request, Operator $operator)
    {
        try {
            $backup = $operator->recover($request->operationId());
        } catch (Throwable $e) {
            $message = $this->localizeOperationDiagnostic(LogMasker::mask($e->getMessage()));

            return response()->json(['message' => $message], 409);
        }

        return response()->json([
            'message' => xe_trans('operation.recovered'),
            'backup' => basename($backup),
        ]);
    }

    /**
     * Read progress without changing the operation state or its lock.
     */
    public function progress(Operator $operator, OperationErrorClassifier $classifier, Doctor $doctor)
    {
        $status = $operator->status();

        $log = $status['diagnostic']
            ? [
                'text' => null,
                'error' => xe_trans('operation.logStateInvalid'),
                'truncated' => false,
            ]
            : $operator->readLog($status['id'], storage_path());

        $inProgress = $status['process'] === 'running'
            || in_array($status['status'], [
                'ready',
                'running',
            ], true);

        $succeed = $status['status'] === 'succeed' && $status['process'] !== 'running';

        $retry = $this->operationRetry(
            $operator,
            $status,
        );

        $retryReason = xe_trans($retry === null ? 'operation.retryUnavailable' : 'operation.retryAvailable');

        $failed = ! $inProgress && in_array($status['status'], ['failed', 'expired'], true);

        $error = $failed ? $this->buildErrorSummary(
            $classifier,
            $doctor,
            $log['text'] ?? $status['error_message'] ?? $status['last_error'],
        ) : null;

        $status = $this->localizeOperationStatus($status);

        return api_render(
            'update.progress',
            ['status' => $status],
            $status + [
                'in_progress' => $inProgress,
                'failed' => $failed,
                'error' => $error,
                'succeed' => $succeed,
                'redirect' => ! $inProgress && ! $status['diagnostic'] ? $this->resolveOperationDoneRoute($operator) : null,
                'log' => $log['text'],
                'log_error' => $this->localizeOperationDiagnostic($log['error']),
                'log_truncated' => $log['truncated'],
                'retry_url' => $retry,
                'retry_reason' => $retryReason,
            ],
        );
    }

    /**
     * @param array<string, mixed> $status
     * @return array<string, mixed>
     */
    private function localizeOperationStatus(array $status): array
    {
        $status['recovery_reason'] = $this->localizeOperationDiagnostic($status['recovery_reason']);
        $status['type_label'] = xe_trans(
            $status['type'] === null ? 'operation.state.unknown' : 'operation.type.'.$status['type'],
        );
        $status['status_label'] = xe_trans('operation.state.'.$status['status']);
        $status['process_label'] = xe_trans('operation.state.'.$status['process']);

        return $status;
    }

    private function localizeOperationDiagnostic(?string $message): ?string
    {
        $diagnostic = $message === null ? null : OperationDiagnostic::tryFrom($message);

        return $diagnostic === null ? $message : xe_trans('operation.diagnostic.'.$diagnostic->name);
    }

    private function operationRetry(Operator $operator, array $status): ?string
    {
        if (
            $status['diagnostic']
            || $status['locked']
            || $status['process'] !== 'ended'
            || $status['type'] !== Operator::TYPE_CORE
            || ! in_array($status['status'], [
                'failed',
                'expired',
            ], true)
        ) {
            return null;
        }

        /** @var CoreOperation $operation */
        $operation = $operator->getOperation();
        $target = $operation->getVersion();

        if ($target !== __XE_VERSION__ || version_compare(
            __XE_VERSION__,
            app(Application::class)->getInstalledVersion(),
            '<='
        )) {
            return null;
        }

        return route('settings.coreupdate.show');
    }

    private function buildErrorSummary(OperationErrorClassifier $classifier, Doctor $doctor, ?string $log): array
    {
        // Polling must not contact remote repositories or the database.
        try {
            $report = $doctor->inspect(checkDatabase: false, checkDiskSpace: true);
        } catch (ErrorException|RuntimeException $exception) {
            report($exception);
            $report = null;
        }

        return $classifier->classify($log, $report);
    }

    private function resolveOperationDoneRoute(Operator $operator): string
    {
        if (($operator->isPlugin() || $operator->isPrivate()) && Route::has('settings.plugins.installed')) {
            return route('settings.plugins.installed');
        }

        return route('settings.coreupdate.show');
    }
}
