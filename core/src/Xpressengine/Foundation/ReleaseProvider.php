<?php

/**
 * ReleaseProvider.php
 *
 * PHP version 7
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Foundation;

use Exception;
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
 * @link        https://xpressengine.io
 */
class ReleaseProvider
{
    private const VERSION_PATTERN = '/^\d+(?:\.\d+)+(?:[-+._][a-z0-9][a-z0-9.+_-]*)?$/iD';

    /**
     * Filesystem instance
     *
     * @var Filesystem
     */
    protected readonly Filesystem $filesystem;

    /**
     * Released core versions
     *
     * @var list<string>|null
     */
    protected $coreVersions;

    /**
     * ReleaseProvider constructor.
     *
     * @param Filesystem $filesystem Filesystem instance
     */
    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    /**
     * Get latest version.
     *
     * @return string
     * @throws Exception
     */
    public function getLatestCoreVersion()
    {
        $versions = $this->coreVersions();

        return $versions === [] ? __XE_VERSION__ : $versions[array_key_last($versions)];
    }

    /**
     * Unlike the CLI fallback, an empty release index cannot confirm the latest version.
     *
     * @return array{coreStatus: string, latest: ?string, updatables: list<string>}
     */
    public function getCoreUpdateStatus(?string $installedVersion): array
    {
        try {
            $latest = $this->coreVersions() === [] ? null : $this->getLatestCoreVersion();
        } catch (GuzzleException | RuntimeException) {
            $latest = null;
        }

        $coreStatus = match (true) {
            ! preg_match(self::VERSION_PATTERN, $installedVersion ?? ''),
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
     * @return array
     * @throws \GuzzleHttp\Exception\GuzzleException|Exception
     */
    public function coreVersions()
    {
        if ($this->coreVersions === null) {
            $response = $this->getHttpClient()->request(
                'GET',
                'https://start.xpressengine.io/download/versions.txt',
                [
                    'connect_timeout' => 5,
                    'timeout' => 15,
                ],
            );

            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException('fail to get released information');
            }

            $versions = [];

            foreach (preg_split('/\r\n?|\n/', $response->getBody()->getContents()) as $line) {
                $version = basename(trim($line), '.zip');

                if (preg_match(self::VERSION_PATTERN, $version)) {
                    $versions[$version] = $version;
                }
            }

            usort($versions, 'version_compare');
            $this->coreVersions = $versions;
        }

        return $this->coreVersions;
    }

    /**
     * Get updatable versions.
     *
     * @return array
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getUpdatableVersions()
    {
        $updates = [];

        foreach ($this->coreVersions() as $version) {
            if (version_compare($version, __XE_VERSION__, '>')) {
                $updates[] = $version;
            }
        }

        return $updates;
    }

    /**
     * Download release
     *
     * @param string $ver version
     * @param string $dir directory for file save
     * @return string
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function download($ver, $dir)
    {
        if (! is_string($ver) || preg_match(self::VERSION_PATTERN, $ver) !== 1) {
            throw new RuntimeException('Invalid release version.');
        }

        if (! $this->filesystem->isDirectory($dir)) {
            if (! $this->filesystem->makeDirectory($dir, 0755, true) && ! $this->filesystem->isDirectory($dir)) {
                throw new RuntimeException("Cannot create release download directory [{$dir}].");
            }
        }

        $file = $this->getFileName($ver);
        $filepath = $dir.'/'.$file;

        $response = $this->getHttpClient()->request(
            'GET',
            'https://start.xpressengine.io/download/'.$file,
            [
                'http_errors' => false,
                'sink' => $filepath,
                'connect_timeout' => 5,
                'timeout' => 300,
            ],
        );

        if ($response->getStatusCode() !== 200) {
            $this->filesystem->delete($filepath);

            throw new Exception(
                "Release archive [{$file}] unavailable (HTTP {$response->getStatusCode()}). "
                .'Deploy the verified target release locally before running xe:update --skip-download.',
            );
        }

        return $filepath;
    }

    /**
     * Get release file name.
     *
     * @param string $ver version
     * @return string
     */
    protected function getFileName($ver)
    {
        return 'changed.'.$ver.'.zip';
    }

    /**
     * Get http client.
     *
     * @return \GuzzleHttp\Client
     */
    protected function getHttpClient()
    {
        return new \GuzzleHttp\Client;
    }
}
