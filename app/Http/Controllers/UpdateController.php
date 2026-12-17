<?php

/**
 * UpdateController.php
 *
 * PHP version 7
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Http\Controllers;

use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use XePresenter;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Http\Request;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class UpdateController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class UpdateController extends Controller
{
    use ArtisanBackgroundHelper;

    /**
     * Show core status.
     *
     * @param Operator $operator Operator
     * @param ReleaseProvider $releaseProvider ReleaseProvider
     * @param PluginHandler $handler PluginHandler
     * @param PluginProvider $provider PluginProvider
     * @return \Xpressengine\Presenter\Presentable
     */
    public function show(
        Operator $operator,
        ReleaseProvider $releaseProvider,
        PluginHandler $handler,
        PluginProvider $provider,
    ) {
        if ($operator->isInProgress()) {
            return redirect()->route('settings.operation.index');
        }

        $installedVersion = app()->getInstalledVersion();
        $core = $releaseProvider->getCoreUpdateStatus($installedVersion);
        $useCoreWebUpdate = config('xe.settings.use_core_web_update');

        $collection = $handler->getAllPlugins(true);
        $fetched = $collection->fetchByInstallType('fetched');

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

        $available = ini_get('allow_url_fopen') ? true : false;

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
     * @param Request $request request
     * @param Operator $operator Operator instance
     * @param ReleaseProvider $releaseProvider ReleaseProvider
     * @return \Illuminate\Http\RedirectResponse
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function update(Request $request, Operator $operator, ReleaseProvider $releaseProvider)
    {
        if ($operator->isLocked()) {
            throw new HttpException(422, xe_trans('xe::alreadyProceeding'));
        }

        $useCoreWebUpdate = config('xe.settings.use_core_web_update');

        if ($useCoreWebUpdate == false && $request->get('use_core_web_update') != 'Y') {
            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::adminSiteDisableCoreWebUpdate'),
            ]);
        }

        $version = $request->get('version') ?: __XE_VERSION__;

        if (! in_array($version, $releaseProvider->coreVersions())) {
            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::unknownVersion', ['ver' => $version]),
            ]);
        }

        $latestVersion = $releaseProvider->getLatestCoreVersion();

        $skipDownload = version_compare(__XE_VERSION__, $latestVersion) === 0
            || $request->get('skip-download') === 'Y';

        $skipComposer = $request->get('skip-composer') === 'Y';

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
     * @param $operator $operator Operator instance
     * @return \Xpressengine\Presenter\Presentable
     */
    public function showOperation(Operator $operator)
    {
        $status = $operator->status();

        return XePresenter::make('update.operation', compact('status'));
    }

    /**
     * Archive and recover a terminated operation without restarting it.
     */
    public function recoverOperation(Request $request, Operator $operator)
    {
        $request->validate(['id' => ['required', 'string', 'regex:/^[a-f0-9]{32}$/D']]);

        try {
            $backup = $operator->recover($request->input('id'));
        } catch (\Throwable $e) {
            return response()->json(['message' => Operator::maskLog($e->getMessage())], 409);
        }

        return response()->json([
            'message' => 'Operation recovered; it has not been restarted. Review the failure before retrying.',
            'backup' => basename($backup),
        ]);
    }

    private function operationRetry(Operator $operator, array $status): ?string
    {
        if (
            $status['diagnostic'] || $status['locked'] || $status['process'] !== 'ended'
            || $status['type'] !== Operator::TYPE_CORE
            || ! in_array($status['status'], ['failed', 'expired'], true)
        ) {
            return null;
        }

        $target = $operator->getOperation()->getVersion();
        if ($target !== __XE_VERSION__ || version_compare(__XE_VERSION__, app()->getInstalledVersion(), '<=')) {
            return null;
        }

        return route('settings.coreupdate.show');
    }

    /**
     * Read progress without changing the operation state or its lock.
     */
    public function progress(Operator $operator)
    {
        $status = $operator->status();
        $log = $status['diagnostic']
            ? ['text' => null, 'error' => 'Fix the state diagnostic before reading logs.', 'truncated' => false]
            : $operator->readLog($status['id'], storage_path());
        $inProgress = $status['process'] === 'running'
            || in_array($status['status'], ['ready', 'running'], true);
        $succeed = $status['status'] === 'succeed' && $status['process'] !== 'running';
        $retry = $this->operationRetry($operator, $status);

        return api_render('update.progress', compact('status'), $status + [
            'in_progress' => $inProgress,
            'succeed' => $succeed,
            'redirect' => ! $inProgress ? route('settings.coreupdate.show') : null,
            'log' => $log['text'],
            'log_error' => $log['error'],
            'log_truncated' => $log['truncated'],
            'retry_url' => $retry,
            'retry_reason' => $retry === null
                ? 'Retry is separate from recovery. Review the cause and installed packages; core resume requires the matching local release newer than the installed version.'
                : 'Review the core update options before resuming the matching local release.',
        ]);
    }
}
