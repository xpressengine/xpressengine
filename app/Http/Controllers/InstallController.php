<?php

/**
 * Class InstallController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Console\Commands\XeInstallCommand;
use Illuminate\Contracts\Cookie\QueueingFactory as JarContract;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use LogicException;
use PDO;
use PDOException;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;
use Xpressengine\Foundation\Application as XeApplication;

/**
 * Class InstallController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstallController extends Controller
{
    private const array DATABASE_RULES = [
        'database_driver' => 'nullable|string|in:mysql,cubrid',
        'database_host' => 'nullable|string|max:255|not_regex:/[;\x00]/',
        'database_port' => 'bail|nullable|integer|between:1,65535',
        'database_name' => 'required|string|max:64|not_regex:/[;\x00]/',
        'database_user_name' => 'nullable|string|max:255',
        'database_charset' => 'nullable|string|regex:/^[A-Za-z0-9_]{1,64}$/D',
    ];

    /**
     * Show page for installation.
     *
     * @param Request $request request
     * @return View
     */
    public function index(Request $request)
    {
        $locale = $request->query('_l');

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
     * @return JsonResponse
     */
    public function check(Request $request)
    {
        $requirementMet = false;
        $message = null;

        switch ($request->query('key')) {
            case 'directoryPermission':
                $paths = [
                    base_path('bootstrap/cache'),
                    base_path('config/'.config('app.env', 'production')),
                    base_path('storage/'),
                ];

                $requirementMet = true;

                foreach ($paths as $path) {
                    if (! is_writable($path)) {
                        $requirementMet = false;
                        $message = 'Write permission required to "'.$path.'" directory ';

                        break;
                    }
                }

                break;

            case 'phpVersion':
                $requirementMet = PHP_VERSION_ID >= 80_300;

                break;

            case 'pdo':
                $requirementMet = extension_loaded('PDO')
                    && (extension_loaded('pdo_mysql') || extension_loaded('pdo_cubrid'));

                break;

            case 'curl':
                $requirementMet = extension_loaded('curl');

                break;

            case 'fileinfo':
                $requirementMet = extension_loaded('fileinfo');

                break;

            case 'gd':
                $requirementMet = extension_loaded('gd')
                    && function_exists('imagejpeg')
                    && function_exists('imagepng')
                    && function_exists('imagegif');

                break;

            case 'mbstring':
                $requirementMet = extension_loaded('mbstring');

                break;

            case 'openssl':
                $requirementMet = extension_loaded('openssl');

                break;

            case 'zip':
                $requirementMet = extension_loaded('zip');

                break;
        }

        return response()->json([
            'result' => $requirementMet,
            'message' => $message,
        ]);
    }

    public function testDb(Request $request)
    {
        if ($this->isInstalled()) {
            return response()->json([
                'result' => false,
                'message' => 'Already installed.',
            ], Response::HTTP_CONFLICT);
        }
        $validator = $this->getValidationFactory()->make($request->all(), [
            'database_password' => 'nullable|string',
        ] + self::DATABASE_RULES, [
            'database_name.required' => 'Database name is required.',
            'database_driver.in' => 'Unsupported database driver.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'result' => false,
                'message' => $validator->errors()->first(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validatedInput = $validator->validated();
        $connection = null;

        try {
            $connection = app('db.factory')->make([
                'driver' => $validatedInput['database_driver'] ?? 'mysql',
                'host' => ($validatedInput['database_host'] ?? '') ?: 'localhost',
                'port' => $validatedInput['database_port'] ?? 3_306,
                'database' => $validatedInput['database_name'],
                'username' => ($validatedInput['database_user_name'] ?? '') ?: 'root',
                'password' => $validatedInput['database_password'] ?? '',
                'charset' => $validatedInput['database_charset'] ?? 'utf8',
                'collation' => null,
                'prefix' => '',
                'options' => [PDO::ATTR_TIMEOUT => 3],
            ], 'xe-install-test');
            $connection->getPdo();

            return response()->json([
                'result' => true,
                'message' => 'Connection successful!',
            ]);
        } catch (PDOException|QueryException|InvalidArgumentException) {
            return response()->json(
                [
                    'result' => false,
                    'message' => 'Database connection failed. Check the connection settings.',
                ],
                422,
            );
        } finally {
            $connection?->disconnect();
        }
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
        $input['web_url'] = is_string($url) ? XeInstallCommand::normalizeSiteUrl($url) : $url;

        $validator = $this->getValidationFactory()->make($input, [
            'admin_email' => 'bail|required|string|email',
            'admin_password' => 'bail|required|string|confirmed',
            'admin_password_confirmation' => 'required|string',
            'admin_login_id' => 'nullable|string',
            'admin_display_name' => 'nullable|string',
            'database_password' => 'required|string',
            'database_prefix' => 'nullable|string',
            'web_url' => 'required|string',
            'web_timezone' => 'nullable|string|timezone',
            'locale' => 'nullable|string|in:ko,en',
        ] + self::DATABASE_RULES);

        if ($validator->fails()) {
            return $this->back($validator->errors()->first(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validatedInput = $validator->validated();

        try {
            $exitCode = $this->runInstaller($validatedInput);
        } catch (RuntimeException|InvalidArgumentException|ValidationException $error) {
            // 설치 오류에 DB 접속 정보가 포함될 수 있어 예외 메시지는 노출하지 않는다.
            app('log')->error('XE installation failed.', [
                'type' => $error::class,
                'code' => $error->getCode(),
            ]);
            $exitCode = XeInstallCommand::FAILURE;
        }

        if ($exitCode !== XeInstallCommand::SUCCESS || ! $this->isInstalled()) {
            return $this->back('Installation failed.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (isset($validatedInput['locale'])) {
            $cookie->queue($cookie->forever('locale', $validatedInput['locale']));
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
        return file_exists($this->xeApplication()->getInstalledPath());
    }

    private function runInstaller(array $validatedInput): int
    {
        $installationYaml = Yaml::dump([
            'site' => [
                'locale' => $validatedInput['locale'] ?? 'ko',
                'url' => $validatedInput['web_url'],
                'timezone' => $validatedInput['web_timezone'] ?? 'Asia/Seoul',
            ],
            'admin' => [
                'email' => $validatedInput['admin_email'],
                'login_id' => $validatedInput['admin_login_id'] ?? 'admin',
                'password' => $validatedInput['admin_password'],
                'display_name' => $validatedInput['admin_display_name'] ?? 'admin',
            ],
            'database' => [
                'driver' => $validatedInput['database_driver'] ?? 'mysql',
                'host' => $validatedInput['database_host'] ?? 'localhost',
                'port' => $validatedInput['database_port'] ?? '3306',
                'dbname' => $validatedInput['database_name'],
                'username' => $validatedInput['database_user_name'] ?? 'root',
                'password' => $validatedInput['database_password'],
                'charset' => $validatedInput['database_charset'] ?? 'utf8',
                'prefix' => $validatedInput['database_prefix'] ?? 'xe',
            ],
        ]);

        // 설치 중 권한이 바뀌는 storage 밖에 두고, 스트림이 닫히면 삭제한다.
        $configStream = tmpfile();

        if ($configStream === false) {
            throw new RuntimeException('Unable to create the installation configuration.');
        }

        try {
            if (fwrite($configStream, $installationYaml) !== strlen($installationYaml) || ! fflush($configStream)) {
                throw new RuntimeException('Unable to write the installation configuration.');
            }

            return Artisan::call('xe:install', [
                '--config' => stream_get_meta_data($configStream)['uri'],
                '--no-interaction' => true,
            ]);
        } finally {
            fclose($configStream);
        }
    }

    // 설치 중 세션 키가 바뀌므로 입력값을 세션에 저장하지 않는다.
    private function back(string $message, int $status): Response
    {
        $message = json_encode($message, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);

        return response("<script>alert({$message}); history.back();</script>", $status);
    }

    private function xeApplication(): XeApplication
    {
        $application = app();

        if (! $application instanceof XeApplication) {
            throw new LogicException(
                message: 'XE install controller requires an Xpressengine application instance.',
            );
        }

        return $application;
    }
}
