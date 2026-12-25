<?php

/**
 * Class Application
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation;

use ErrorException;
use Illuminate\Foundation\Application as BaseApplication;
use Override;
use Xpressengine\Http\Request;

/**
 * Class Application
 *
 * XE 런타임에서 사용하는 Laravel Application 확장 지점을 제공한다.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Application extends BaseApplication
{
    /**
     * 일반 플러그인이 배치되는 프로젝트 기준 디렉터리명이다.
     */
    private const string PLUGINS_DIRECTORY = 'plugins';

    /**
     * private 플러그인이 배치되는 프로젝트 기준 디렉터리명이다.
     */
    private const string PRIVATES_DIRECTORY = 'privates';

    /**
     * 인터셉션 proxy 클래스가 생성되는 storage 기준 경로다.
     */
    private const string PROXIES_STORAGE_PATH = 'app/interception';

    /**
     * XE 설치 완료 여부와 설치 버전을 확인하는 storage 기준 파일 경로다.
     */
    private const string INSTALLED_STORAGE_PATH = 'app/installed';

    /**
     * 설치 완료 파일에서 읽은 XE 버전을 요청 생명주기 동안 캐시한다.
     */
    private ?string $installedVersion = null;

    /**
     * XE 설치 구조에서 사용할 public 경로를 반환한다.
     *
     * 명시적으로 지정된 public 경로가 없으면 기존 XE 배포 구조에 맞춰 프로젝트 루트를 public 경로로 사용한다.
     */
    #[Override]
    public function publicPath($path = ''): string
    {
        return $this->joinPaths(basePath: $this->publicPath ?: $this->basePath, path: $path);
    }

    /**
     * public 경로를 컨테이너 바인딩과 함께 교체한다.
     *
     * Laravel 내부 서비스가 path.public 바인딩을 통해 같은 경로를 참조하도록 값 설정과 컨테이너 갱신을 함께 수행한다.
     *
     * @param string $path path for the public
     */
    #[Override]
    public function usePublicPath($path): self
    {
        return parent::usePublicPath(
            $path,
        );
    }

    /**
     * 일반 플러그인이 배치되는 프로젝트 기준 경로를 반환한다.
     *
     * @param string $path 추가 하위 경로
     */
    public function pluginsPath(string $path = ''): string
    {
        return $this->joinPaths(
            $this->basePath(self::PLUGINS_DIRECTORY),
            $path,
        );
    }

    /**
     * private 플러그인이 배치되는 프로젝트 기준 경로를 반환한다.
     *
     * @param string $path 추가 하위 경로
     */
    public function privatesPath(string $path = ''): string
    {
        return $this->joinPaths(
            $this->basePath(self::PRIVATES_DIRECTORY),
            $path,
        );
    }

    /**
     * 인터셉션 proxy 클래스가 생성되는 storage 경로를 반환한다.
     *
     * @param string $path 추가 하위 경로
     */
    public function proxiesPath(string $path = ''): string
    {
        return $this->joinPaths(
            basePath: $this->storagePath(self::PROXIES_STORAGE_PATH),
            path: $path,
        );
    }

    /**
     * 부트스트랩 중 재사용할 플러그인 캐시 파일 경로를 반환한다.
     */
    public function getCachedPluginsPath(): string
    {
        return $this->bootstrapPath(
            path: 'cache/plugins.php',
        );
    }

    /**
     * XE 설치 완료 여부와 설치 버전을 확인하는 기준 파일 경로를 반환한다.
     */
    public function getInstalledPath(): string
    {
        return $this->storagePath(
            path: self::INSTALLED_STORAGE_PATH,
        );
    }

    /**
     * 설치 완료 파일에 기록된 XE 버전을 반환한다.
     *
     * 설치 전 단계에서는 파일이 없을 수 있으므로 null을 반환하고, 파일을 읽은 뒤에는 반복 I/O를 피하기 위해 값을 캐시한다.
     */
    public function getInstalledVersion(): ?string
    {
        if ($this->installedVersion !== null) {
            return $this->installedVersion;
        }

        $path = $this->getInstalledPath();

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        // 확인 직후 파일이 교체되거나 사라지면 다음 조회에서 다시 읽는다.
        try {
            $version = file_get_contents($path);
        } catch (ErrorException) {
            return null;
        }

        if ($version === false) {
            return null;
        }

        return $this->installedVersion = trim($version);
    }

    /**
     * XE 설치 완료 여부를 반환한다.
     */
    public function isInstalled(): bool
    {
        return $this->getInstalledVersion() !== null;
    }

    /**
     * XE 코어가 의존하는 서비스 이름과 구현 클래스 별칭을 컨테이너에 등록한다.
     *
     * Laravel 기본 별칭을 먼저 등록하고, XE 전용 애플리케이션과 요청 클래스만 추가로 연결한다.
     */
    #[Override]
    public function registerCoreContainerAliases(): void
    {
        parent::registerCoreContainerAliases();

        $this->alias('app', self::class);
        $this->alias('request', Request::class);
    }

    #[Override]
    public function useStoragePath($path)
    {
        parent::useStoragePath($path);

        $this->instance('path.proxies', $this->proxiesPath());
        $this->installedVersion = null;

        return $this;
    }

    /**
     * Laravel 기본 경로 바인딩에 XE 전용 경로 바인딩을 추가한다.
     *
     * XE 서비스 프로바이더와 레거시 helper가 path.plugins, path.privates, path.proxies를 컨테이너에서 조회한다.
     */
    #[Override]
    protected function bindPathsInContainer(): void
    {
        parent::bindPathsInContainer();

        // XE 전용 리소스 경로를 컨테이너에서 동일한 키로 조회할 수 있게 등록한다.
        $this->instance(
            'path.plugins',
            $this->pluginsPath(),
        );

        $this->instance(
            'path.privates',
            $this->privatesPath(),
        );

        $this->instance(
            'path.proxies',
            $this->proxiesPath(),
        );
    }
}
