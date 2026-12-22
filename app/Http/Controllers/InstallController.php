<?php

/**
 * InstallController.php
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

use App\Console\Commands\XeInstall;
use Illuminate\Contracts\Cookie\QueueingFactory as JarContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;

/**
 * Class InstallController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class InstallController extends Controller
{
    /**
     * Show page for installation.
     *
     * @param Request $request request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $locale = $request->input('_l');

        if (in_array($locale, [
            'ko',
            'en',
        ], true)) {
            app()->setLocale($locale);
        }

        Lang::getLoader()->addNamespace('xe', resource_path('views/install/lang'));

        return view('install.index');
    }

    /**
     * Check system environment.
     *
     * @param Request $request request
     * @return \Illuminate\Http\JsonResponse
     */
    public function check(Request $request)
    {
        $result = false;
        $message = null;

        switch ($request->get('key')) {
            case 'directoryPermission':
                $paths = [
                    base_path('bootstrap/cache'),
                    base_path('config/'.config('app.env', 'production')),
                    base_path('storage/'),
                ];

                $result = true;

                foreach ($paths as $path) {
                    if (! is_writable($path)) {
                        $result = false;
                        $message = 'Write permission required to "'.$path.'" directory ';

                        break;
                    }
                }

                break;

            case 'phpVersion':
                $result = PHP_VERSION_ID >= 80_200;

                break;

            case 'pdo':
                $result = extension_loaded('PDO')
                    && (extension_loaded('pdo_mysql') || extension_loaded('pdo_cubrid'));

                break;

            case 'curl':
                $result = extension_loaded('curl');

                break;

            case 'fileinfo':
                $result = extension_loaded('fileinfo');

                break;

            case 'gd':
                $result = extension_loaded('gd')
                    && function_exists('imagejpeg')
                    && function_exists('imagepng')
                    && function_exists('imagegif');

                break;

            case 'mbstring':
                $result = extension_loaded('mbstring');

                break;

            case 'openssl':
                $result = extension_loaded('openssl');

                break;

            case 'zip':
                $result = extension_loaded('zip');

                break;
        }

        return response()->json([
            'result' => $result,
            'message' => $message,
        ]);
    }

    /**
     * Do install the application.
     *
     * @param Request $request request
     * @param JarContract $cookie cookie
     * @return RedirectResponse|Response
     */
    public function install(Request $request, JarContract $cookie)
    {
        if ($this->isInstalled()) {
            return response('Already installed.', Response::HTTP_CONFLICT);
        }

        $input = $request->all();
        $url = $input['web_url'] ?? 'http://localhost';
        $input['web_url'] = is_string($url) ? XeInstall::normalizeSiteUrl($url) : $url;

        $validator = $this->getValidationFactory()->make($input, [
            'admin_email' => 'bail|required|string|email',
            'admin_password' => 'bail|required|string|confirmed',
            'admin_password_confirmation' => 'required|string',
            'admin_login_id' => 'nullable|string',
            'admin_display_name' => 'nullable|string',
            'database_driver' => 'nullable|string|in:mysql,cubrid',
            'database_host' => 'nullable|string',
            'database_port' => 'bail|nullable|integer|between:1,65535',
            'database_name' => 'required|string',
            'database_user_name' => 'nullable|string',
            'database_password' => 'required|string',
            'database_charset' => 'nullable|string|in:utf8,utf8mb4',
            'database_prefix' => 'nullable|string',
            'web_url' => 'required|string',
            'web_timezone' => 'nullable|string|timezone',
            'locale' => 'nullable|string|in:ko,en',
        ]);

        if ($validator->fails()) {
            return $this->back($validator->errors()->first(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $validator->validated();

        try {
            $status = $this->runInstaller($data);
        } catch (RuntimeException|InvalidArgumentException|ValidationException $error) {
            // 설치 오류에 DB 접속 정보가 포함될 수 있어 예외 메시지는 노출하지 않는다.
            app('log')->error('XE installation failed.', [
                'type' => $error::class,
                'code' => $error->getCode(),
            ]);
            $status = XeInstall::FAILURE;
        }

        if ($status !== XeInstall::SUCCESS || ! $this->isInstalled()) {
            return $this->back('Installation failed.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (isset($data['locale'])) {
            $cookie->queue($cookie->forever('locale', $data['locale']));
        }

        return new RedirectResponse($request->root(), Response::HTTP_SEE_OTHER);
    }

    /**
     * Indicate if the application was installed
     *
     * @return bool
     */
    protected function isInstalled()
    {
        return file_exists(app()->getInstalledPath());
    }

    private function runInstaller(array $data): int
    {
        $config = Yaml::dump([
            'site' => [
                'locale' => $data['locale'] ?? 'ko',
                'url' => $data['web_url'],
                'timezone' => $data['web_timezone'] ?? 'Asia/Seoul',
            ],
            'admin' => [
                'email' => $data['admin_email'],
                'login_id' => $data['admin_login_id'] ?? 'admin',
                'password' => $data['admin_password'],
                'display_name' => $data['admin_display_name'] ?? 'admin',
            ],
            'database' => [
                'driver' => $data['database_driver'] ?? 'mysql',
                'host' => $data['database_host'] ?? 'localhost',
                'port' => $data['database_port'] ?? '3306',
                'dbname' => $data['database_name'],
                'username' => $data['database_user_name'] ?? 'root',
                'password' => $data['database_password'],
                'charset' => $data['database_charset'] ?? 'utf8',
                'prefix' => $data['database_prefix'] ?? 'xe',
            ],
        ]);

        // 설치 중 권한이 바뀌는 storage 밖에 두고, 스트림이 닫히면 삭제한다.
        $file = tmpfile();

        if ($file === false) {
            throw new RuntimeException('Unable to create the installation configuration.');
        }

        try {
            if (fwrite($file, $config) !== strlen($config) || ! fflush($file)) {
                throw new RuntimeException('Unable to write the installation configuration.');
            }

            return Artisan::call('xe:install', [
                '--config' => stream_get_meta_data($file)['uri'],
                '--no-interaction' => true,
            ]);
        } finally {
            fclose($file);
        }
    }

    // 설치 중 세션 키가 바뀌므로 입력값을 세션에 저장하지 않는다.
    private function back(string $message, int $status): Response
    {
        $message = json_encode($message, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);

        return response("<script>alert({$message}); history.back();</script>", $status);
    }
}
