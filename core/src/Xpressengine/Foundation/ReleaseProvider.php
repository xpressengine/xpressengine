<?php

/**
 * Class ReleaseProvider
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;

/**
 * Class ReleaseProvider
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ReleaseProvider
{
    private const string RELEASE_VERSION_PATTERN = '/^\d+(?:\.\d+){0,3}(?:[-+][a-z0-9][a-z0-9.-]*)?$/iD';

    private const string RELEASE_BASE_URL = 'https://start.xpressengine.io/download';

    private const int DOWNLOAD_DIRECTORY_PERMISSION = 0755;

    private const int RELEASE_HTTP_TIMEOUT = 60;

    private const int RELEASE_HTTP_CONNECT_TIMEOUT = 10;

    /** @var list<string>|null */
    private ?array $cachedCoreVersions = null;

    public function __construct(
        private readonly Filesystem $filesystem,
        private ?Client $httpClient = null,
    ) {
    }

    public function getLatestCoreVersion(): string
    {
        $coreVersions = $this->coreVersions();

        $latestVersionIndex = array_key_last($coreVersions);

        if ($latestVersionIndex === null) {
            throw new RuntimeException('released core version information is empty');
        }

        return $coreVersions[$latestVersionIndex];
    }

    /**
     * @return array{
     *     coreStatus: string,
     *     latest: ?string,
     *     updatables: list<string>
     * }
     */
    public function getCoreUpdateStatus(?string $installedVersion): array
    {
        try {
            $latest = $this->getLatestCoreVersion();
        } catch (GuzzleException|RuntimeException) {
            $latest = null;
        }

        $coreStatus = match (true) {
            ! preg_match(self::RELEASE_VERSION_PATTERN, $installedVersion ?? ''),
            version_compare($installedVersion, __XE_VERSION__, '>') => 'conflict',
            $latest === null => 'unavailable',
            version_compare($latest, __XE_VERSION__, '<') => 'stale',
            version_compare($latest, __XE_VERSION__, '>'),
            version_compare($installedVersion, __XE_VERSION__, '<') => 'updatable',
            default => 'latest',
        };

        $updatables = $coreStatus === 'updatable' ? $this->getUpdatableVersions() : [];

        return compact('coreStatus', 'latest', 'updatables');
    }

    /**
     * Get released core versions.
     *
     * @return list<string>
     * @throws GuzzleException
     */
    public function coreVersions(): array
    {
        if ($this->cachedCoreVersions === null) {
            $releaseVersionsUrl = self::RELEASE_BASE_URL.'/versions.txt';
            $releaseVersionsResponse = $this->httpClient()->request(method: 'GET', uri: $releaseVersionsUrl);

            if ($releaseVersionsResponse->getStatusCode() !== 200) {
                throw new RuntimeException('fail to get released information');
            }

            $releaseVersions = [];

            foreach (preg_split('/\r\n?|\n/', $releaseVersionsResponse->getBody()->getContents()) as $releaseVersionLine) {
                $normalizedVersion = basename(trim($releaseVersionLine), suffix: '.zip');

                if (preg_match(self::RELEASE_VERSION_PATTERN, $normalizedVersion)) {
                    $releaseVersions[$normalizedVersion] = $normalizedVersion;
                }
            }

            usort($releaseVersions, version_compare(...));
            $this->cachedCoreVersions = $releaseVersions;
        }

        return $this->cachedCoreVersions;
    }

    /**
     * Get updatable versions.
     *
     * @return array
     * @throws GuzzleException
     */
    public function getUpdatableVersions(): array
    {
        $currentCoreVersion = $this->currentVersion();
        return array_values(array_filter(
            $this->coreVersions(),
            static fn ($version) => version_compare($currentCoreVersion, $version) === -1,
        ));
    }

    /**
     * Download release
     *
     * @throws GuzzleException|Exception
     */
    public function download(string $version, string $downloadDirectory): string
    {
        $this->assertSafeVersion($version);

        if (! $this->filesystem->isDirectory($downloadDirectory)
            && ! $this->filesystem->makeDirectory($downloadDirectory, self::DOWNLOAD_DIRECTORY_PERMISSION, true)
            && ! $this->filesystem->isDirectory($downloadDirectory)
        ) {
            throw new RuntimeException("Cannot create release download directory [{$downloadDirectory}].");
        }

        $releaseFileName = $this->releaseFileName($version);
        $releaseFilePath = $downloadDirectory.'/'.$releaseFileName;

        try {
            $downloadResponse = $this->httpClient()->request(
                method: 'GET',
                uri: self::RELEASE_BASE_URL.'/'.$releaseFileName,
                options: [
                    'http_errors' => false,
                    'sink' => $releaseFilePath,
                ],
            );
        } catch (GuzzleException $exception) {
            $this->filesystem->delete($releaseFilePath);

            throw $exception;
        }

        if ($downloadResponse->getStatusCode() !== 200) {
            $this->filesystem->delete($releaseFilePath);

            throw new Exception(
                "Release archive [{$releaseFileName}] unavailable (HTTP {$downloadResponse->getStatusCode()}). "
                .'Deploy the verified target release locally before running xe:update --skip-download.',
            );
        }

        return $releaseFilePath;
    }

    private function releaseFileName(string $version): string
    {
        return 'changed.'.$version.'.zip';
    }

    private function currentVersion(): string
    {
        if (defined('__XE_VERSION__')) {
            return (string) constant('__XE_VERSION__');
        }

        return '0.0.0';
    }

    private function assertSafeVersion(string $version): void
    {
        if (preg_match(self::RELEASE_VERSION_PATTERN, $version) !== 1) {
            throw new RuntimeException(sprintf('invalid release version [%s]', $version));
        }
    }

    private function httpClient(): Client
    {
        return $this->httpClient ??= new Client([
            'timeout' => self::RELEASE_HTTP_TIMEOUT,
            'connect_timeout' => self::RELEASE_HTTP_CONNECT_TIMEOUT,
        ]);
    }
}
