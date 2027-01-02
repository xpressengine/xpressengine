<?php

/**
 * Class SettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeConfig;
use App\Facades\XeMedia;
use App\Facades\XeSEO;
use App\Facades\XeSite;
use App\Facades\XeStorage;
use App\Http\LocalRedirect;
use App\Http\Requests\Auth\AdminAuthRequest;
use App\Http\Requests\Auth\ShowAdminAuthRequest;
use App\Http\Requests\SearchLogRequest;
use App\Http\Requests\UpdatePermissionRequest;
use App\Http\Requests\UpdateSettingsRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XePresenter;
use Xpressengine\Captcha\Exceptions\MissingConfigurationException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\Exceptions\InvalidArgumentException as InvalidConfigArgumentException;
use Xpressengine\Config\Exceptions\NotExistsException;
use Xpressengine\Log\Models\Log;
use Xpressengine\Log\Services\LoggerStoreService;
use Xpressengine\Log\Services\LogPersistenceService;
use Xpressengine\Media\Exceptions\UnknownTypeException;
use Xpressengine\Permission\Exceptions\PermissionException;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Settings\Exceptions\PermissionIDNotFoundException;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\User\Models\UnknownUser;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;

/**
 * Class SettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingsController extends Controller
{
    private const string DELETE_FILE_MARKER = '__delete_file__';

    /**
     * Show the form for setting.
     *
     * @return Presentable
     */
    public function editSetting()
    {
        return XePresenter::make('settings.setting');
    }

    /**
     * Update setting.
     *
     * @return RedirectResponse
     *
     * @throws InvalidConfigArgumentException
     * @throws InvalidFileException
     * @throws MissingConfigurationException
     * @throws NotExistsException
     * @throws UnknownTypeException
     */
    public function updateSetting(UpdateSettingsRequest $request)
    {
        $this->updateDefaultSetting($request->defaultSettings());
        $this->updateSite($request->siteAddress());
        $this->updateSEOSetting($request->seoSettings());
        $this->updateWebmasterSetting($request->webmasterSettings());
        $this->updatePluginInstallSetting($request->pluginInstallSettings());
        $this->updateLoginCaptcha($request->loginCaptchaSetting());

        return Redirect::back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Show the edit form for the site permission.
     *
     * @param PermissionHandler $permissionHandler PermissionHandler instance
     *
     * @return Presentable
     *
     * @throws PermissionIDNotFoundException
     * @throws PermissionException
     */
    public function editPermissions(PermissionHandler $permissionHandler)
    {
        /** @var SettingsHandler $settingsHandler */
        $settingsHandler = app('xe.settings');
        $permissionGroups = $settingsHandler->getPermissionList();

        foreach ($permissionGroups as &$group) {
            foreach ($group as &$item) {
                $permission = $permissionHandler->get('settings.'.$item['id']);

                if ($permission === null) {
                    $permission = $permissionHandler->register(
                        'settings.'.$item['id'],
                        new Grant,
                    );
                }
                $item['id'] = 'settings.'.$item['id'];
                $item['permission'] = $permission;
                $item['access'] = $permission->pure('access');
            }
        }

        return XePresenter::make('settings.permissions', ['permissionGroups' => $permissionGroups]);
    }

    /**
     * Update setting of the site permission.
     *
     * @param PermissionHandler $permissionHandler PermissionHandler instance
     * @param string $permissionId identifier
     *
     * @return RedirectResponse
     *
     * @throws PermissionException
     */
    public function updatePermission(
        PermissionHandler $permissionHandler,
        UpdatePermissionRequest $request,
        $permissionId,
    ) {
        $inputs = $request->validated();
        $siteKey = $request->siteKey();
        $grant = $this->createAccessGrant($inputs);

        // Older forms omit group exclusions. Only an explicit empty field clears them.
        if (! array_key_exists('accessExceptGroup', $inputs)) {
            $access = $permissionHandler->get($permissionId, $siteKey)?->pure('access');

            if (isset($access[Grant::EXCEPT_GROUP_TYPE])) {
                $grant->add('access', Grant::EXCEPT_GROUP_TYPE, $access[Grant::EXCEPT_GROUP_TYPE]);
            }
        }

        $permissionHandler->register($permissionId, $grant, $siteKey);

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Show the list of logs.
     *
     * @param UserHandler $userHandler UserHandler instance
     *
     * @return Presentable
     *
     * @throws InvalidArgumentException
     */
    public function indexLog(
        SearchLogRequest $request,
        LoggerStoreService $loggerStoreService,
        LogPersistenceService $logPersistenceService,
        UserHandler $userHandler,
    ) {
        $loggers = $loggerStoreService->listLoggerClasses();
        $query = $this->searchLog($request, $logPersistenceService);

        $logs = $query->paginate(20)->appends($request->query());

        $admins = $userHandler->whereIn('rating', [
            Rating::MANAGER,
            Rating::SUPER,
        ])->get();

        return XePresenter::make('settings.logs.index', [
            'loggers' => $loggers,
            'logs' => $logs,
            'admins' => $admins,
        ]);
    }

    /**
     * Download logs to the client.
     *
     * @return StreamedResponse
     */
    public function saveLog(
        SearchLogRequest $request,
        LoggerStoreService $loggerStoreService,
        LogPersistenceService $logPersistenceService,
    ) {
        $loggers = $loggerStoreService->listLoggerClasses();
        $query = $this->searchLog($request, $logPersistenceService);

        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8;',
            'Content-Disposition' => 'attachment; filename='.date('Y-m-d H:i:s').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $logs = $query->get();

        $callback = function () use ($logs, $loggers, $logPersistenceService) {
            $file = fopen('php://output', 'w');

            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, ['일시', '타입', '관리자', '요약', '대상ID', 'IP주소', '자세히'], "\t", '"', '');

            foreach ($logs as $log) {
                $logger = array_get($loggers, $log->type);
                $user = $log->getUser();
                $actor = $user->getDisplayName();

                if (! $user instanceof UnknownUser) {
                    $actor .= '('.$user->email.')';
                }

                $detail = $logPersistenceService->find($log->id);
                $description = $detail->method.', '.$detail->url;

                foreach ($detail->parameters as $key => $value) {
                    $description .= ', '.$key.':'.(is_array($value)
                        ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
                        : $value);
                }

                self::writeLogRow($file, [
                    $log->created_at->format('y-m-d H:i:s'),
                    $logger ? $logger::getLoggerTitle() : $log->type,
                    $actor,
                    $log->summary,
                    $log->target_id,
                    $log->ipaddress,
                    $description,
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    /**
     * Show log information by given id.
     *
     * @param string $id identifier
     *
     * @return mixed
     */
    public function showLog(LogPersistenceService $logPersistenceService, $id)
    {
        $log = $logPersistenceService->find($id);

        return api_render('settings.logs.show', ['log' => $log]);
    }

    /**
     * Cache clear.
     *
     * @return RedirectResponse
     */
    public function cacheClear()
    {
        Artisan::call('cache:clear');

        return redirect()->route('settings.setting.edit')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::wasRecreateCache'),
            ]);
    }

    /**
     * Get authenticate view for administrator
     *
     * @param UrlGenerator $urlGenerator UrlGenerator instance
     *
     * @return Presentable
     */
    public function getAdminAuth(ShowAdminAuthRequest $request, UrlGenerator $urlGenerator)
    {
        $redirectUrl = LocalRedirect::validate($request, $request->redirectUrl($urlGenerator->previous()))
            ?? route('settings.dashboard');

        return XePresenter::make('settings.admin', ['redirectUrl' => $redirectUrl]);
    }

    /**
     * Attempt to authenticate the administrator.
     *
     * @return RedirectResponse
     */
    public function postAdminAuth(AdminAuthRequest $request)
    {
        $credentials = $request->validated();

        if (app('auth')->guard()->attemptAdminAuth($credentials)) {
            return redirect()->to(LocalRedirect::intended($request, route('settings.dashboard'), $request->redirectUrl()));
        }

        return redirect()->to(LocalRedirect::validate($request, url()->previous()) ?? route('settings.auth.admin'))->with(
            'alert',
            [
                'type' => 'failed',
                'message' => xe_trans('xe::msgInvalidPassword'),
            ],
        );
    }

    /**
     * Default Setting Update
     *
     * @param array $inputs default setting inputs
     *
     * @return void
     *
     * @throws InvalidConfigArgumentException
     * @throws InvalidFileException
     * @throws NotExistsException
     */
    protected function updateDefaultSetting($inputs)
    {
        /** @var SiteHandler $siteHandler */
        $siteHandler = app(SiteHandler::class);

        $oldConfig = $siteHandler->getSiteConfig();

        /* resolve site_title */
        if (array_key_exists('site_title', $inputs)) {
            $oldConfig['site_title'] = $inputs['site_title'];
        }

        /* resolve favicon */
        $uploaded = array_get($inputs, 'favicon');

        if ($uploaded === self::DELETE_FILE_MARKER) {
            $this->deleteSavedFile($oldConfig, 'favicon');
            $oldConfig->set('favicon', null);
        } elseif ($uploaded instanceof UploadedFile) {
            $favicon = $this->saveFile($oldConfig, 'favicon', $uploaded, 'public/favicon/default');
            $oldConfig['favicon'] = $favicon;
        }

        $siteHandler->putSiteConfig($oldConfig);
    }

    /**
     * Site Setting Update
     *
     * @return void
     */
    protected function updateSite(mixed $siteAddress)
    {
        $site = XeSite::getCurrentSite();

        if ($siteAddress !== null) {
            $site['host'] = $siteAddress;
            $site->save();
        }

        XeSite::setCurrentSite($site);
    }

    /**
     * SEO Setting Update
     *
     * @param array $inputs SEO setting inputs
     *
     * @return void
     *
     * @throws InvalidFileException
     * @throws NotExistsException
     * @throws UnknownTypeException
     */
    protected function updateSEOSetting($inputs)
    {
        $setting = XeSEO::getSetting();
        $setting->set($inputs);

        if (array_key_exists('siteImage', $inputs) && $inputs['siteImage'] !== null) {
            $file = XeStorage::upload($inputs['siteImage'], 'public/seo');
            $image = XeMedia::make($file);

            if (! $image instanceof \Xpressengine\Media\Models\Image) {
                throw new UnknownTypeException;
            }

            $setting->setSiteImage($image);
        }
    }

    /**
     * Webmaster Setting Update
     *
     * @param array $inputs Webmaster setting inputs
     *
     * @return void
     *
     * @throws NotExistsException
     */
    protected function updateWebmasterSetting($inputs)
    {
        $userConfig = XeConfig::get('user.common');

        foreach ($inputs as $key => $value) {
            if (isset($userConfig[$key])) {
                $userConfig[$key] = $value;
            }
        }

        XeConfig::modify($userConfig);
    }

    /**
     * Plugin Install Setting Update
     *
     * @param array $inputs plugin install inputs
     *
     * @return void
     *
     * @throws NotExistsException
     */
    protected function updatePluginInstallSetting($inputs)
    {
        foreach ($inputs as $key => $value) {
            if ($value == null) {
                $inputs[$key] = '';
            }
        }

        $config = XeConfig::get('plugin');

        $siteToken = $inputs['site_token'];
        $config->set('site_token', $siteToken);

        if (isset($inputs['composer_home'])) {
            $config->set('composer_home', $inputs['composer_home']);
        }
        XeConfig::modify($config);
    }

    /**
     * @throws MissingConfigurationException
     * @throws NotExistsException
     */
    protected function updateLoginCaptcha(mixed $useCaptcha)
    {
        $captchaManager = app('xe.captcha');

        if ($useCaptcha === null) {
            return;
        }

        if ($useCaptcha === 'true' && ! $captchaManager->available()) {
            throw new MissingConfigurationException;
        }

        $registerConfig = XeConfig::get('user.register');
        $registerConfig->set('useCaptcha', $useCaptcha);

        XeConfig::modify($registerConfig);
    }

    /**
     * @param ConfigEntity $setting
     * @param string $key
     */
    protected function deleteSavedFile($setting, $key)
    {
        $fileId = $setting->get("{$key}.id");

        if ($fileId !== null && ($file = app('xe.storage')->find($fileId))) {
            app('xe.storage')->delete($file);
        }
    }

    /**
     * Save uploaded file.
     *
     * @param ConfigEntity $oldSetting config for old
     * @param string $key config field key
     * @param string $path path
     * @param string $disk disk name
     *
     * @return array
     *
     * @throws InvalidFileException
     */
    protected function saveFile(
        $oldSetting,
        $key,
        UploadedFile $file,
        $path,
        $disk = 'local',
    ) {
        $this->deleteSavedFile($oldSetting, $key);

        // save new file
        $file = app('xe.storage')->upload(
            $file,
            $path,
            null,
            $disk,
        );
        $saved = [
            'id' => $file->id,
            'filename' => $file->clientname,
        ];

        if (app('xe.media')->is($file)) {
            $mediaFile = app('xe.media')->make($file);
            $saved['path'] = $mediaFile->url();
        }

        return $saved;
    }

    /**
     * Create the grant of access
     *
     * @param array $inputs to create grant params array
     *
     * @return Grant
     */
    protected function createAccessGrant(array $inputs)
    {
        $grant = new Grant;

        $rating = array_get($inputs, 'accessRating', Rating::SUPER);
        $group = $this->innerParamParsing($inputs['accessGroup'] ?? '');
        $user = $this->innerParamParsing($inputs['accessUser'] ?? '');
        $except = $this->innerParamParsing($inputs['accessExcept'] ?? '');

        $grant->add('access', 'rating', $rating);
        $grant->add('access', 'group', $group);
        $grant->add('access', 'user', $user);
        $grant->add('access', 'except', $except);

        if (array_key_exists('accessExceptGroup', $inputs)) {
            $grant->add('access', Grant::EXCEPT_GROUP_TYPE, $this->innerParamParsing($inputs['accessExceptGroup'] ?? ''));
        }

        return $grant;
    }

    /**
     * Parse the given parameter.
     *
     * @param string $param parameter
     *
     * @return array
     */
    protected function innerParamParsing($param)
    {
        if (empty($param)) {
            return [];
        }

        $values = explode(',', $param);

        return array_filter($values);
    }

    /**
     * Build query for log.
     *
     * @return Builder<Log>
     */
    protected function searchLog(SearchLogRequest $request, LogPersistenceService $logPersistenceService)
    {
        $query = $logPersistenceService->query()->with('user')->orderBy('created_at', 'desc');

        $startDate = $request->startDate();
        $endDate = $request->endDate();

        $query->whereBetween('created_at', [
            $startDate.' 00:00:00', $endDate.' 23:59:59',
        ]);

        $type = $request->logType();

        if ($type) {
            $query->where('type', $type);
        }

        $userId = $request->userId();

        if ($userId) {
            $query->where('user_id', $userId);
        }

        // resolve search keyword
        // keyfield가 지정되지 않을 경우 url, summary를 대상으로 검색함
        $field = $request->searchFields();

        if ($keyword = $request->keyword()) {
            $query->where(
                function (Builder $q) use ($field, $keyword) {
                    foreach (explode(',', $field) as $f) {
                        $q->orWhere($f, 'like', '%'.$keyword.'%');
                    }
                },
            );
        }

        return $query;
    }

    /**
     * @param resource $file
     * @param list<mixed> $cells
     */
    private static function writeLogRow($file, array $cells): void
    {
        foreach ($cells as $index => $value) {
            $text = str_replace(["\t", "\r", "\n"], ' ', (string) $value);
            $cells[$index] = preg_match('/\A[\x00-\x20]*[=+@-]/', $text) ? "'".$text : $text;
        }

        fputcsv($file, $cells, "\t", '"', '');
    }
}
