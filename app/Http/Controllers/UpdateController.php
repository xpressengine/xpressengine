<?php

/**
 * Class UpdateController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use ErrorException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Xpressengine\Doctor\Diagnostics\Doctor;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\Operations\CoreOperation;
use Xpressengine\Foundation\Operations\OperationErrorClassifier;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Http\Request;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateController extends Controller
{
    use ArtisanBackgroundHelper;

    /**
     * Show core status.
     *
     * @param  Operator  $operator  Operator
     * @param  ReleaseProvider  $releaseProvider  ReleaseProvider
     * @param  PluginHandler  $handler  PluginHandler
     * @param  PluginProvider  $provider  PluginProvider
     * @return Presentable|RedirectResponse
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
            $core + compact(
                'installedVersion',
                'plugins',
                'available',
                'operation',
                'useCoreWebUpdate',
            ),
        );
    }

    /**
     * Update core.
     *
     * @param  Request  $request  request
     * @param  Operator  $operator  Operator instance
     * @param  ReleaseProvider  $releaseProvider  ReleaseProvider
     * @return RedirectResponse
     * @throws GuzzleException
     */
    public function update(Request $request, Operator $operator, ReleaseProvider $releaseProvider)
    {
        if ($operator->isLocked()) {
            throw new HttpException(422, xe_trans('xe::alreadyProceeding'));
        }

        $useCoreWebUpdate = config('xe.settings.use_core_web_update');

        if ($useCoreWebUpdate == false && $request->input('use_core_web_update') != 'Y') {
            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::adminSiteDisableCoreWebUpdate'),
            ]);
        }

        $version = $request->input('version') ?: __XE_VERSION__;

        if (! is_string($version) || ! in_array($version, $releaseProvider->coreVersions(), true)) {
            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::unknownVersion', ['ver' => is_string($version) ? $version : '']),
            ]);
        }

        $latestVersion = $releaseProvider->getLatestCoreVersion();

        $skipDownload = version_compare(__XE_VERSION__, $latestVersion) === 0
            || $request->input('skip-download') === 'Y';

        $skipComposer = $request->input('skip-composer') === 'Y';

        if (! $skipDownload) {
            $skipComposer = false;
        }

        $this->runArtisanOperation($operator->setCoreMode(false), 'xe:update', [
            'version' => $version,
            '--skip-download' => $skipDownload,
            '--skip-composer' => $skipComposer,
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
     * @param  Operator  $operator  Operator instance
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

        return XePresenter::make('update.operation', compact('status'));
    }

    /**
     * Archive and recover a terminated operation without restarting it.
     *
     * @noinspection PhpUnused
     */
    public function recoverOperation(Request $request, Operator $operator)
    {
        $request->validate([
            'id' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{32}$/D',
            ]
        ]);

        try {
            $backup = $operator->recover($request->input('id'));
        } catch (Throwable $e) {
            return response()->json(['message' => LogMasker::mask($e->getMessage())], 409);
        }

        return response()->json([
            'message' => 'Operation recovered; it has not been restarted. Review the failure before retrying.',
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
                'error' => 'Fix the state diagnostic before reading logs.',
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

        $retryReason = $retry === null
            ? 'Retry is separate from recovery. Review the cause and installed packages; core resume requires the matching local release newer than the installed version.'
            : 'Review the core update options before resuming the matching local release.';

        $failed = ! $inProgress && in_array($status['status'], ['failed', 'expired'], true);

        $error = $failed ? $this->buildErrorSummary(
            $classifier,
            $doctor,
            $log['text'] ?? $status['error_message'] ?? $status['last_error'],
        ) : null;

        return api_render(
            'update.progress',
            compact('status'),
            $status + [
                'in_progress' => $inProgress,
                'failed' => $failed,
                'error' => $error,
                'succeed' => $succeed,
                'redirect' => ! $inProgress && ! $status['diagnostic'] ? $this->resolveOperationDoneRoute($operator) : null,
                'log' => $log['text'],
                'log_error' => $log['error'],
                'log_truncated' => $log['truncated'],
                'retry_url' => $retry,
                'retry_reason' => $retryReason,
            ]
        );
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

        if ($target !== __XE_VERSION__ || version_compare(__XE_VERSION__, app(Application::class)->getInstalledVersion(), '<=')) {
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
