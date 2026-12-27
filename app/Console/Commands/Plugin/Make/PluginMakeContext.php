<?php

/**
 * Class PluginMakeContext
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Make;

use App\Console\Commands\Plugin\Migrations\PluginMigrationPaths;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * Class PluginMakeContext
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PluginMakeContext
{
    public function __construct(
        private PluginHandler $pluginHandler,
        private Filesystem $files,
    ) {
    }

    public function resolvePlugin(string $pluginId): PluginEntity
    {
        $pluginEntity = $this->pluginHandler->getPlugin(
            $pluginId,
        );

        if (! $pluginEntity instanceof PluginEntity) {
            throw new RuntimeException(
                'Plugin not found: '.$pluginId,
            );
        }

        return $pluginEntity;
    }

    public function resolveAutoloadRoot(PluginEntity $pluginEntity): array
    {
        $composerPath = $pluginEntity->getPath('composer.json');

        if (! $this->files->exists($composerPath)) {
            throw new RuntimeException(
                'composer.json not found: '.$composerPath,
            );
        }

        // 플러그인 클래스 생성 경계는 composer autoload.psr-4가 기준이므로 필수 설정 여부를 먼저 검증한다.
        $payload = json_decode(
            (string) $this->files->get($composerPath),
            associative: true,
        );

        $psr4 = $payload['autoload']['psr-4'] ?? null;

        if (! is_array($psr4) || $psr4 === []) {
            throw new RuntimeException(
                'autoload.psr-4 is required in plugin composer.json: '.$pluginEntity->getId(),
            );
        }

        $namespace = (string) array_key_first($psr4);
        $path = array_values((array) reset($psr4))[0] ?? null;

        // 여러 소스 루트가 있으면 첫 번째 경로에 새 클래스를 생성한다.
        if ($namespace === '' || ! is_string($path)) {
            throw new RuntimeException(
                'Invalid autoload.psr-4 in plugin composer.json: '.$pluginEntity->getId(),
            );
        }

        $path = str_replace('\\', '/', $path);

        while (str_starts_with($path, './')) {
            $path = substr($path, 2);
        }

        if ($path === '.') {
            $path = '';
        }

        if ($path !== '') {
            $path = $this->normalizeRelativePath($path, 'autoload path');
        }

        return [
            rtrim($namespace, '\\').'\\',
            $path === '' ? '' : $path.'/',
        ];
    }

    public function rootNamespace(PluginEntity $pluginEntity): string
    {
        return $this->resolveAutoloadRoot($pluginEntity)[0];
    }

    public function classFilePath(PluginEntity $pluginEntity, string $fqcn): string
    {
        [$rootNamespace, $autoloadPath] = $this->resolveAutoloadRoot(
            $pluginEntity,
        );

        $relativeClass = str_starts_with($fqcn, $rootNamespace)
            ? substr($fqcn, strlen($rootNamespace))
            : $fqcn;

        $relativePath = trim(
            str_replace('\\', '/', $relativeClass),
            '/',
        );

        $relativePath = $this->normalizeRelativePath(
            $relativePath,
            'class name',
        );

        return $pluginEntity->getPath(
            $autoloadPath.$relativePath.'.php',
        );
    }

    public function migrationPath(PluginEntity $pluginEntity): string
    {
        return PluginMigrationPaths::withinPlugin(
            $pluginEntity,
            $pluginEntity->getPath(PluginMigrationPaths::GENERATED),
        );
    }

    public function configPath(PluginEntity $pluginEntity, string $name): string
    {
        $relativePath = $this->normalizeRelativePath(
            $name,
            'config name',
        );

        return $pluginEntity->getPath('config/'.$relativePath);
    }

    public function viewPath(PluginEntity $pluginEntity, string $view): string
    {
        $view = trim(str_replace('\\', '/', $view), '/');

        if (str_contains($view, '..')) {
            throw new RuntimeException(
                "Invalid plugin make view name: {$view}",
            );
        }

        $relativePath = $this->normalizeRelativePath(
            str_replace('.', '/', $view),
            'view name',
        );

        $path = $pluginEntity->getPath('views/'.$relativePath.'.blade.php');
        $root = realpath($pluginEntity->getPath());
        $ancestor = $path;

        while (! file_exists($ancestor) && ! is_link($ancestor)) {
            $ancestor = dirname($ancestor);
        }

        $resolved = realpath($ancestor);

        if (
            $root === false
            || $resolved === false
            || (
                $resolved !== $root
                && ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)
            )
        ) {
            throw new RuntimeException("Plugin view path escapes the plugin: {$view}");
        }

        return $path;
    }

    private function normalizeRelativePath(string $path, string $label): string
    {
        $path = str_replace('\\', '/', $path);

        if (
            $path === ''
            || str_contains($path, "\0")
            || str_contains($path, ':')
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:\//', $path) === 1
        ) {
            throw new RuntimeException(
                "Invalid plugin make {$label}: {$path}",
            );
        }

        $normalizedPath = trim(
            $path,
            '/',
        );

        if (
            $normalizedPath === ''
            || preg_match('#(^|/)\.\.?(/|$)#', $normalizedPath) === 1
        ) {
            throw new RuntimeException(
                "Invalid plugin make {$label}: {$path}",
            );
        }

        return $normalizedPath;
    }
}
