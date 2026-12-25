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

    public function __construct(
        private readonly Application $application,
    ) {
    }

    /**
     * 코어 업데이트 상태를 표시한다.
     *
     * @param  PluginHandler  $handler  PluginHandler
     * @param  PluginProvider  $provider  PluginProvider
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

        $installedVersion = $this->application->getInstalledVersion();

        $core = $releaseProvider->getCoreUpdateStatus(
            $installedVersion,
        );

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
            // 스토어에 연결할 수 없어도 코어 상태는 표시한다.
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

    /**
     * 로컬 버전 또는 서버 목록에 있는 새 릴리스만 업데이트 작업으로 등록한다.
     */
    public function update(
        CoreUpdateRequest $request,
        Operator $operator,
        ReleaseProvider $releaseProvider
    ): RedirectResponse {
        $version = $request->version();
        $usesLocalRelease = $version === __XE_VERSION__;

        if (! $usesLocalRelease) {
            try {
                $isValidRemoteRelease = ! $request->shouldSkipDownload()
                    && version_compare($version, __XE_VERSION__, '>')
                    && in_array(
                        $version,
                        $releaseProvider->coreVersions(),
                        strict: true,
                    );
            } catch (GuzzleException|RuntimeException) {
                return back()->with('alert', [
                    'type' => 'danger',
                    'message' => xe_trans('xe::coreReleaseCheckFailed'),
                ]);
            }

            if (! $isValidRemoteRelease) {
                return back()->with('alert', [
                    'type' => 'danger',
                    'message' => xe_trans('xe::unknownVersion', ['ver' => $version]),
                ]);
            }
        }

        $this->runArtisanOperation($operator->setCoreMode(run: false), 'xe:update', [
            'version' => $version,
            '--skip-download' => $usesLocalRelease,
            '--skip-composer' => $usesLocalRelease && $request->shouldSkipComposer(),
            '--no-interaction' => true,
        ]);

        return redirect()->route('settings.operation.index')->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::startUpdate'),
        ]);
    }

    /**
     * 현재 작업 상태를 표시한다.
     *
     * @param  Operator  $operator  작업 관리자
     * @return Presentable|RedirectResponse
     *
     * @noinspection PhpUnused
     */
    public function showOperation(Operator $operator)
    {
        $status = $operator->status();

        $isCompleteOrIdle = $status['status'] === 'succeed' || $status['type'] === null;

        $shouldRedirect = ! $status['diagnostic']
            && $status['process'] !== 'running'
            && $isCompleteOrIdle;

        if ($shouldRedirect) {
            return redirect()->to($this->resolveOperationDoneRoute($operator));
        }

        return XePresenter::make(
            'update.operation',
            ['status' => $this->localizeOperationStatus($status)]
        );
    }

    /**
     * 작업 상태와 잠금을 변경하지 않고 진행 상황을 조회한다.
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

        $operationState = $status['status'];
        $processState = $status['process'];
        $isWorkerRunning = $processState === 'running';

        // 제한 시간이 지나도 프로세스가 살아 있으면 작업은 진행 중이다.
        $isInProgress = $isWorkerRunning
            || in_array(
                $operationState,
                ['ready', 'running'],
                strict: true,
            );
        $hasSucceeded = ! $isWorkerRunning && $operationState === 'succeed';

        $hasFailed = match ($operationState) {
            'failed' => ! $isWorkerRunning,
            'expired' => $processState === 'ended',
            default => false,
        };

        $retryUrl = $this->operationRetry($operator, $status);

        $retryReason = match (true) {
            $retryUrl !== null => xe_trans('operation.retryAvailable'),
            $status['recovered'] => xe_trans('operation.retryUnavailable'),
            default => null,
        };

        $errorSummary = null;

        if ($hasFailed) {
            $errorLog = $log['text'] ?? $status['error_message'] ?? $status['last_error'];
            $errorSummary = $this->buildErrorSummary($classifier, $doctor, $errorLog);
        }

        $status = $this->localizeOperationStatus($status);
        $redirect = null;

        if ($hasSucceeded) {
            $redirect = $this->resolveOperationDoneRoute($operator);
        }

        return api_render(
            'update.progress',
            ['status' => $status],
            $status + [
                'in_progress' => $isInProgress,
                'failed' => $hasFailed,
                'error' => $errorSummary,
                'succeed' => $hasSucceeded,
                'redirect' => $redirect,

                'log' => $log['text'],
                'log_error' => $this->localizeOperationDiagnostic($log['error']),
                'log_truncated' => $log['truncated'],

                'retry_url' => $retryUrl,
                'retry_reason' => $retryReason,
            ],
        );
    }

    /**
     * 종료된 작업의 상태를 백업하고 잠금을 해제한다. 작업을 재시작하지 않는다.
     *
     * @noinspection PhpUnused
     */
    public function recoverOperation(RecoverOperationRequest $request, Operator $operator)
    {
        try {
            $backup = $operator->recover($request->operationId());
        } catch (Throwable $e) {
            $message = $this->localizeOperationDiagnostic(LogMasker::mask($e->getMessage()));

            return response()->json(
                ['message' => $message],
                status: 409,
            );
        }

        return response()->json([
            'message' => xe_trans('operation.recovered'),
            'backup' => basename($backup),
        ]);
    }

    /**
     * @param  array<string, mixed>  $status
     * @return array<string, mixed>
     */
    private function localizeOperationStatus(array $status): array
    {
        $status['recovery_reason'] = $this->localizeOperationDiagnostic($status['recovery_reason']);

        $status['type_label'] = $status['type'] === null
            ? xe_trans('operation.state.unknown')
            : xe_trans('operation.type.'.$status['type']);

        $status['status_label'] = $status['diagnostic']
            ? xe_trans('operation.lookupFailed')
            : xe_trans('operation.state.'.$status['status']);

        $status['process_label'] = xe_trans('operation.state.'.$status['process']);

        return $status;
    }

    /**
     * 알려진 진단 메시지만 번역하고 나머지는 원문을 유지한다.
     */
    private function localizeOperationDiagnostic(?string $message): ?string
    {
        $diagnostic = null;

        if ($message !== null) {
            $diagnostic = OperationDiagnostic::tryFrom($message);
        }

        return $diagnostic === null ? $message : xe_trans('operation.diagnostic.'.$diagnostic->name);
    }

    /**
     * 작업이 종료되고 잠금이 해제된 로컬 코어 업데이트에만 재시도 주소를 제공한다.
     *
     * @param  array<string, mixed>  $status
     */
    private function operationRetry(Operator $operator, array $status): ?string
    {
        if (
            $status['diagnostic']
            || $status['locked']
            || $status['process'] !== 'ended'
        ) {
            return null;
        }

        $isRetryableCoreUpdate = $status['type'] === Operator::TYPE_CORE
            && in_array(
                $status['status'],
                ['failed', 'expired'],
                strict: true,
            );

        if (! $isRetryableCoreUpdate) {
            return null;
        }

        /** @var CoreOperation $operation */
        $operation = $operator->getOperation();
        $targetVersion = $operation->getVersion();

        if ($targetVersion !== __XE_VERSION__) {
            return null;
        }

        $installedVersion = $this->application->getInstalledVersion();
        $isUpdateAvailable = version_compare(__XE_VERSION__, $installedVersion, '>');

        if (! $isUpdateAvailable) {
            return null;
        }

        return route('settings.coreupdate.show');
    }

    /**
     * 로그와 로컬 점검 결과로 실패 원인을 분류한다. 점검이 실패하면 로그만 사용한다.
     *
     * @return array<string, mixed>
     */
    private function buildErrorSummary(OperationErrorClassifier $classifier, Doctor $doctor, ?string $log): array
    {
        // 작업 상태를 주기적으로 조회할 때는 원격 저장소나 데이터베이스에 접속하지 않는다.
        try {
            $report = $doctor->inspect(
                checkDatabase: false,
                checkDiskSpace: true,
            );
        } catch (ErrorException|RuntimeException $exception) {
            report($exception);
            $report = null;
        }

        return $classifier->classify($log, $report);
    }

    /**
     * 작업 종류와 등록된 라우트에 따라 완료 후 이동할 관리 화면을 결정한다.
     */
    private function resolveOperationDoneRoute(Operator $operator): string
    {
        if (($operator->isPlugin() || $operator->isPrivate()) && Route::has('settings.plugins.installed')) {
            return route('settings.plugins.installed');
        }

        return route('settings.coreupdate.show');
    }
}
