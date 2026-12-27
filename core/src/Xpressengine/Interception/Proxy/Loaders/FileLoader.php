<?php

/**
 * Class FileLoader
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Loaders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy\Loaders;

use Xpressengine\Interception\Exceptions\ProxyFileWriteException;
use Xpressengine\Interception\Proxy\Contracts\Loader;
use Xpressengine\Interception\Proxy\ProxyConfig;
use Xpressengine\Interception\Proxy\ProxyDefinition;

/**
 * Class FileLoader
 *
 * 생성된 프록시 코드를 지정된 저장소 경로에 기록하고 다시 적재한다.
 *
 * - 프록시 산출물을 파일로 저장하고 `require_once`로 현재 프로세스에 적재한다.
 * - 저장 경로의 디렉터리와 파일 권한을 제한값으로 유지한다.
 * - 기존 파일을 재사용할 때도 파일시각과 권한 상태를 함께 점검한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Loaders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FileLoader implements Loader
{
    /**
     * 프록시 디렉터리의 기본 생성 권한이다.
     */
    private const int DEFAULT_DIRECTORY_PERMISSION = 0o700;

    /**
     * 프록시 파일의 기본 생성 권한이다.
     */
    private const int DEFAULT_FILE_PERMISSION = 0o600;

    /**
     * @var array<string, bool>
     */
    private array $proxyFileExistsCache = [];

    /**
     * 프록시 저장 경로와 파일시각 검사용 플래그를 고정한다.
     */
    public function __construct(
        private readonly string $path,
        private readonly bool $checkFileTime = false,
    ) {
    }

    /**
     * 프록시 클래스명에 대응하는 파일 경로를 반환한다.
     */
    public function getProxyPath(string $proxyName): string
    {
        return $this->path.'/'.$proxyName.'.v7.php';
    }

    /**
     * 프록시 파일 존재 여부를 캐시와 함께 확인한다.
     */
    public function hasProxyFile(string $proxyName): bool
    {
        $proxyPath = $this->getProxyPath($proxyName);

        if (array_key_exists($proxyPath, $this->proxyFileExistsCache)) {
            return $this->proxyFileExistsCache[$proxyPath];
        }

        $this->proxyFileExistsCache[$proxyPath] = file_exists($proxyPath);

        return $this->proxyFileExistsCache[$proxyPath];
    }

    /**
     * 기존 프록시 파일을 재사용할 수 있는지 확인한다.
     *
     * 파일시각 검사가 켜져 있으면 대상 클래스보다 최신 파일만 유효하다고 본다.
     */
    public function isProxyFileValid(ProxyConfig $proxyConfig): bool
    {
        $proxyPath = $this->getProxyPath(
            $proxyConfig->getProxyName(),
        );

        if (! $this->hasProxyFile($proxyConfig->getProxyName())) {
            return false;
        }

        if (! $this->isProxyFilePathSafe($proxyPath, true)) {
            return false;
        }

        if (! $this->hasSecureDirectoryPermissions($this->path)) {
            return false;
        }

        if (! $this->hasSecureFilePermissions($proxyPath)) {
            return false;
        }

        if ($this->checkFileTime) {
            $targetPath = $proxyConfig->getTargetPath();

            return filemtime($targetPath) < filemtime($proxyPath);
        }

        return true;
    }

    /**
     * 이미 생성된 프록시 파일을 검증한 뒤 현재 프로세스에 적재한다.
     */
    public function loadProxyFile(string $proxyName): void
    {
        $proxyFilePath = $this->getProxyPath($proxyName);

        $this->ensureProxyFilePathIsSafe($proxyFilePath, true);

        require_once $proxyFilePath;
    }

    /**
     * 프록시 파일을 기록하고 현재 프로세스에 적재한다.
     *
     * @throws ProxyFileWriteException 프록시 디렉터리 생성 또는 파일 기록에 실패한 경우
     */
    public function load(ProxyDefinition $proxyDefinition): void
    {
        $proxyFilePath = $this->getProxyPath(
            $proxyDefinition->getClassName(),
        );

        if (! is_dir($this->path)) {
            $this->makeProxyDirectory();
        } else {
            $this->ensureProxyDirectoryIsSafe();
            $this->ensureDirectoryPermissions($this->path);
        }

        $this->ensureProxyFilePathIsSafe($proxyFilePath, false);

        // 클래스가 이미 로드된 경우에도 기존 산출물의 파일 권한은 재점검해서 느슨한 노출 상태를 남기지 않는다.
        if (class_exists($proxyDefinition->getClassName(), autoload: false)) {
            if (is_file($proxyFilePath)) {
                $this->ensureFilePermissions($proxyFilePath);
            }

            return;
        }

        $this->writeProxyFile($proxyFilePath, $proxyDefinition->getCode());
        $this->proxyFileExistsCache[$proxyFilePath] = true;

        $this->loadProxyFile($proxyDefinition->getClassName());
    }

    /**
     * 로더가 만든 프록시 파일을 모두 삭제한다.
     */
    public function clear(): void
    {
        if (is_dir($this->path)) {
            $this->ensureProxyDirectoryIsSafe();

            foreach (glob($this->path.'/*.php') ?: [] as $proxyFilePath) {
                unlink($proxyFilePath);
                unset($this->proxyFileExistsCache[$proxyFilePath]);
            }
        }
    }

    /**
     * 프록시 저장 디렉터리를 재귀적으로 생성한다.
     *
     * @throws ProxyFileWriteException 디렉터리를 만들 수 없는 경우
     */
    private function makeProxyDirectory(): void
    {
        // 다른 프로세스가 같은 경로를 먼저 만들 수 있으므로, mkdir 실패만 보지 않고 최종 디렉터리 존재 여부까지 확인한다.
        if (
            ! mkdir($concurrentDirectory = $this->path, self::DEFAULT_DIRECTORY_PERMISSION, true)
            && ! is_dir($concurrentDirectory)
        ) {
            throw new ProxyFileWriteException(
                sprintf('Failed to create proxy directory "%s"', $concurrentDirectory),
            );
        }

        $this->ensureProxyDirectoryIsSafe();
        $this->ensureDirectoryPermissions($concurrentDirectory);
    }

    /**
     * 프록시 코드를 같은 디렉터리의 임시 파일에 기록한 뒤 원자적으로 교체한다.
     *
     * 최종 경로에 직접 쓰면 PHP 코드가 끝까지 기록되기 전의 깨진 중간 파일을
     * 다른 요청이 `require_once`할 수 있으므로, 완성된 임시 파일만 최종 프록시 파일명으로 교체한다.
     */
    private function writeProxyFile(string $proxyFilePath, string $code): void
    {
        $tempFilePath = tempnam($this->path, 'proxy_');

        if ($tempFilePath === false) {
            throw new ProxyFileWriteException(
                sprintf('Failed to create temporary proxy file in "%s"', $this->path),
            );
        }

        // 실패한 중간 산출물만 정리하고, 정상 교체된 최종 파일은 건드리지 않기 위한 상태값이다.
        $completed = false;

        try {
            // 임시 파일에 먼저 쓰고 rename으로 교체해 PHP 코드가 끝까지 기록되기 전의 깨진 중간 파일이 require되는 상황을 피한다.
            if (file_put_contents($tempFilePath, $code, flags: LOCK_EX) === false) {
                throw new ProxyFileWriteException($tempFilePath);
            }

            $this->ensureFilePermissions($tempFilePath);

            if (! rename($tempFilePath, $proxyFilePath)) {
                throw new ProxyFileWriteException($proxyFilePath);
            }

            $this->ensureProxyFilePathIsSafe($proxyFilePath, true);
            $this->ensureFilePermissions($proxyFilePath);

            $completed = true;
        } finally {
            if (! $completed && is_file($tempFilePath)) {
                @unlink($tempFilePath);
            }
        }
    }

    /**
     * 프록시 저장소가 의도한 실제 디렉터리인지 확인한다.
     *
     * symlink 디렉터리를 허용하면 프록시 PHP 파일이 설정된 저장소 밖에 생성되거나,
     * 공격자가 통제하는 경로의 파일을 `require_once`로 적재할 수 있다.
     */
    private function ensureProxyDirectoryIsSafe(): void
    {
        if (
            is_link($this->path)
            || ! is_dir($this->path)
            || realpath($this->path) === false
        ) {
            throw new ProxyFileWriteException(
                sprintf('Unsafe proxy directory "%s"', $this->path),
            );
        }
    }

    /**
     * 프록시 파일 경로가 저장소 내부의 일반 파일인지 확인한다.
     *
     * symlink나 특수 파일을 허용하면 생성된 PHP 코드가 의도하지 않은 파일을 덮어쓰거나,
     * 저장소 밖의 PHP 파일을 정상 프록시처럼 `require_once`로 실행할 수 있다.
     */
    private function ensureProxyFilePathIsSafe(string $proxyFilePath, bool $mustExist): void
    {
        if (! $this->isProxyFilePathSafe($proxyFilePath, $mustExist)) {
            throw new ProxyFileWriteException(
                sprintf('Unsafe proxy file path "%s"', $proxyFilePath),
            );
        }
    }

    /**
     * 프록시 파일이 안전하게 쓰거나 실행할 수 있는 경로인지 검사한다.
     *
     * 경로가 저장소 내부에 있더라도 symlink, 특수 파일, 부모 디렉터리 치환이 섞이면
     * 검증한 경로와 실제로 쓰거나 실행되는 파일이 달라질 수 있으므로 단계별로 거부한다.
     */
    private function isProxyFilePathSafe(string $proxyFilePath, bool $mustExist): bool
    {
        if (is_link($this->path) || is_link($proxyFilePath)) {
            return false;
        }

        $directoryPath = realpath($this->path);
        $parentPath = realpath(dirname($proxyFilePath));

        // 프록시 파일의 부모 디렉터리가 설정된 저장소와 다르면 저장소 밖 파일을 쓰거나 실행할 수 있으므로 거부한다.
        if ($directoryPath === false || $parentPath !== $directoryPath) {
            return false;
        }

        if (! file_exists($proxyFilePath)) {
            return ! $mustExist;
        }

        if (! is_file($proxyFilePath)) {
            return false;
        }

        $realProxyFilePath = realpath($proxyFilePath);

        return $realProxyFilePath !== false
            && str_starts_with($realProxyFilePath, $directoryPath.DIRECTORY_SEPARATOR);
    }

    /**
     * 디렉터리 권한이 기대값과 다르면 조정한다.
     */
    private function ensureDirectoryPermissions(string $directoryPath): void
    {
        // 이미 존재하는 프록시 디렉터리라도 권한이 느슨하면 다시 잠가서 하위 파일 노출 가능성을 줄인다.
        if (
            ! $this->hasSecureDirectoryPermissions($directoryPath)
            && ! @chmod($directoryPath, self::DEFAULT_DIRECTORY_PERMISSION)
        ) {
            throw new ProxyFileWriteException(
                sprintf('Failed to set proxy directory permissions for "%s"', $directoryPath),
            );
        }
    }

    /**
     * 파일 권한이 기대값과 다르면 조정한다.
     */
    private function ensureFilePermissions(string $proxyFilePath): void
    {
        // 재사용 중인 기존 프록시 파일도 느슨한 권한이면 다시 잠가서 실행 산출물이 외부에 노출되지 않게 한다.
        if (! $this->hasSecureFilePermissions($proxyFilePath) && ! @chmod(
            $proxyFilePath,
            self::DEFAULT_FILE_PERMISSION,
        )) {
            throw new ProxyFileWriteException(
                sprintf('Failed to set proxy file permissions for "%s"', $proxyFilePath),
            );
        }
    }

    /**
     * 디렉터리 권한이 보안 기준을 충족하는지 확인한다.
     */
    private function hasSecureDirectoryPermissions(string $directoryPath): bool
    {
        return $this->getPermissions($directoryPath) === self::DEFAULT_DIRECTORY_PERMISSION;
    }

    /**
     * 파일 권한이 보안 기준을 충족하는지 확인한다.
     */
    private function hasSecureFilePermissions(string $proxyFilePath): bool
    {
        return $this->getPermissions($proxyFilePath) === self::DEFAULT_FILE_PERMISSION;
    }

    /**
     * 파일 또는 디렉터리의 실제 권한 비트만 추출한다.
     */
    private function getPermissions(string $path): ?int
    {
        $permissions = @fileperms($path);

        if ($permissions === false) {
            return null;
        }

        return $permissions & 0o777;
    }
}
