<?php
/**
 * LoadConfiguration.php
 *
 * PHP version 7
 *
 * @category    Bootstrappers
 * @package     App\Bootstrappers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
namespace App\Bootstrappers;

use Illuminate\Contracts\Config\Repository as RepositoryContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration as BaseLoadConfiguration;

/**
 * Class LoadConfiguration
 *
 * @category    Bootstrappers
 * @package     App\Bootstrappers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class LoadConfiguration extends BaseLoadConfiguration
{
    /**
     * Load the configuration items from all of the files.
     *
     * @param \Illuminate\Contracts\Foundation\Application $app        Application instance
     * @param \Illuminate\Contracts\Config\Repository      $repository Repository instance
     * @return void
     */
    protected function loadConfigurationFiles(Application $app, RepositoryContract $repository)
    {
        $env = env('APP_ENV', 'production');
        $files = $this->getConfigurationFiles($app);
        $filesByEnv = [];
        $merge = !method_exists($app, 'shouldMergeFrameworkConfiguration') || $app->shouldMergeFrameworkConfiguration();
        $base = $merge ? $this->getBaseConfiguration() : [];

        // XE에 없는 설정은 Laravel 기본값을 쓰고, 공통 설정은 Laravel의 병합 규칙을 따른다.
        foreach ($base as $key => $config) {
            if (!isset($files[$key])) {
                $repository->set($key, $config);
            }
        }

        foreach ($files as $key => $path) {
            if (str_starts_with($key, $env.'.')) {
                $filesByEnv[$key] = $path;
            } elseif (!str_contains($key, '.')) {
                $base = $this->loadConfigurationFile($repository, $key, $path, $base);
            }
        }

        // 다른 환경의 하위 디렉터리는 읽지 않는다.
        $this->mergeEnv($repository, $env, $filesByEnv);
    }

    /**
     * Merge the items in the given files into the items.
     *
     * @param RepositoryContract $repository Repository instance
     * @param string             $env        environment
     * @param array              $filesByEnv the files matched by env
     * @return void
     */
    protected function mergeEnv(RepositoryContract $repository, $env, $filesByEnv)
    {
        $ignoreCount = strlen($env) + 1;
        foreach ($filesByEnv as $key => $path) {
            $key = substr($key, $ignoreCount);
            $origin = $repository->get($key, []);

            $overrides = (static fn () => require $path)();

            if ($key === 'mail') {
                $overrides = $this->normalizeMailConfig($overrides);
            }

            $repository->set($key, array_replace_recursive($origin, $overrides));
        }
    }

    // 기존 사이트의 mail.php도 전송 방식별 설정으로 읽는다.
    private function normalizeMailConfig(array $config): array
    {
        if (isset($config['driver'])) {
            $config['default'] ??= $config['driver'];
            unset($config['driver']);
        }

        foreach (['host', 'port', 'encryption', 'username', 'password', 'timeout', 'local_domain'] as $key) {
            if (array_key_exists($key, $config) && ! array_key_exists($key, $config['mailers']['smtp'] ?? [])) {
                $config['mailers']['smtp'][$key] = $config[$key];
            }
        }

        if (isset($config['sendmail'])) {
            $config['mailers']['sendmail']['path'] ??= $config['sendmail'];
        }

        return $config;
    }
}
