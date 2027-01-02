<?php

/**
 * Class LoadConfiguration
 *
 * @category    Bootstrappers
 * @package     App\Bootstrappers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Bootstrappers;

use Illuminate\Contracts\Config\Repository as RepositoryContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration as BaseLoadConfiguration;
use Illuminate\Support\Str;

/**
 * Class LoadConfiguration
 *
 * @category    Bootstrappers
 * @package     App\Bootstrappers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class LoadConfiguration extends BaseLoadConfiguration
{
    private const string DEFAULT_ENVIRONMENT = 'production';

    private const array LEGACY_SMTP_OPTIONS = [
        'host',
        'port',
        'encryption',
        'username',
        'password',
        'timeout',
        'local_domain',
        'source_ip',
    ];

    private const array DISABLED_SMTP_ENCRYPTION = [
        '',
        '0',
        'false',
        'none',
        'null',
        'off',
    ];

    protected function loadConfigurationFiles(Application $app, RepositoryContract $repository)
    {
        $files = $this->getConfigurationFiles($app);
        $this->loadBaseFiles($app, $repository, $files);

        // 기본 app.php를 읽은 뒤 현재 환경의 설정만 병합한다.
        $env = $repository->get('app.env', self::DEFAULT_ENVIRONMENT);
        $prefix = $env.'.';
        $filesByEnv = array_filter(
            $files,
            static fn ($key) => str_starts_with($key, $prefix),
            ARRAY_FILTER_USE_KEY,
        );

        $this->mergeEnv($repository, $env, $filesByEnv);
        $this->applySmtpDefaults($repository);
    }

    protected function mergeEnv(RepositoryContract $repository, $env, $filesByEnv)
    {
        $prefixLength = strlen($env) + 1;

        foreach ($filesByEnv as $qualifiedKey => $path) {
            $key = substr($qualifiedKey, $prefixLength);
            $defaults = $repository->get($key, []);
            $overrides = (static fn () => require $path)();

            if ($key === 'mail') {
                $overrides = $this->normalizeMailConfig($overrides);
            } elseif ($key === 'xe' && isset($overrides['dynamicField']['required']['exceptRouteNames'])) {
                // 숫자 인덱스로 병합하면 기본 목록의 뒷부분이 남으므로 사이트 목록으로 교체한다.
                unset($defaults['dynamicField']['required']['exceptRouteNames']);
                $routes = (array) $overrides['dynamicField']['required']['exceptRouteNames'];
                $overrides['dynamicField']['required']['exceptRouteNames'] = $this->registrationExceptions($routes);
            }

            if ($key === 'xe' && isset($overrides['settings']['trusts'])) {
                unset($defaults['settings']['trusts']);
            }

            $repository->set($key, array_replace_recursive($defaults, $overrides));
        }
    }

    private function loadBaseFiles(Application $app, RepositoryContract $repository, array $files): void
    {
        $shouldMerge = ! method_exists($app, 'shouldMergeFrameworkConfiguration')
            || $app->shouldMergeFrameworkConfiguration();
        $frameworkDefaults = $shouldMerge ? $this->getBaseConfiguration() : [];

        // XE에 없는 설정은 Laravel 기본값을 쓰고, 공통 설정은 Laravel의 병합 규칙을 따른다.
        foreach ($frameworkDefaults as $key => $config) {
            if (! isset($files[$key])) {
                $repository->set($key, $config);
            }
        }

        foreach ($files as $key => $path) {
            if (str_contains($key, '.')) {
                continue;
            }

            $frameworkDefaults = $this->loadConfigurationFile(
                $repository,
                $key,
                $path,
                $frameworkDefaults,
            );
        }
    }

    private function registrationExceptions(array $names): array
    {
        // XE 3.1.3에서는 보완 폼과 저장 경로의 이름이 같았다.
        if (Str::is($names, 'auth.register.add') && ! Str::is($names, 'auth.register.add.store')) {
            $names[] = 'auth.register.add.store';
        }

        return $names;
    }

    private function applySmtpDefaults(RepositoryContract $repository): void
    {
        $smtp = $repository->get('mail.mailers.smtp');

        if (! is_array($smtp) || ! array_key_exists('encryption', $smtp)) {
            return;
        }

        $encryption = strtolower((string) $smtp['encryption']);

        if ($encryption === 'ssl') {
            $smtp['scheme'] ??= 'smtps';
        } elseif ($encryption === 'tls') {
            $smtp['scheme'] ??= 'smtp';
            $smtp['auto_tls'] ??= true;
            $smtp['require_tls'] ??= $smtp['auto_tls'];
        } elseif (in_array($encryption, self::DISABLED_SMTP_ENCRYPTION, true)) {
            $smtp['scheme'] ??= 'smtp';
            $smtp['auto_tls'] ??= false;
            $smtp['require_tls'] ??= false;
        }

        $repository->set('mail.mailers.smtp', $smtp);
    }

    // 기존 mail.php의 최상위 옵션보다 mailers.smtp에 직접 지정한 값(null 포함)을 우선한다.
    private function normalizeMailConfig(array $config): array
    {
        if (isset($config['driver'])) {
            $config['default'] ??= $config['driver'];
            unset($config['driver']);
        }

        foreach (self::LEGACY_SMTP_OPTIONS as $key) {
            if (
                array_key_exists($key, $config)
                && ! array_key_exists($key, $config['mailers']['smtp'] ?? [])
            ) {
                $config['mailers']['smtp'][$key] = $config[$key];
            }
        }

        if (isset($config['sendmail'])) {
            $config['mailers']['sendmail']['path'] ??= $config['sendmail'];
        }

        return $config;
    }
}
