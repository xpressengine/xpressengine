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

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;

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
    /**
     * Filesystem instance
     *
     * @var Filesystem
     */
    protected readonly Filesystem $filesystem;

    /**
     * Released core versions
     *
     * @var array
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
     * @throws \Exception
     */
    public function getLatestCoreVersion()
    {
        $versions = $this->coreVersions();

        return end($versions) ?: __XE_VERSION__;
    }

    /**
     * Get released core versions.
     *
     * @return array
     * @throws \GuzzleHttp\Exception\GuzzleException|\Exception
     */
    public function coreVersions()
    {
        if ($this->coreVersions === null) {
            $response = $this->getHttpClient()->request(
                'GET',
                'http://start.xpressengine.io/download/versions.txt',
                ['connect_timeout' => 5, 'timeout' => 15]
            );

            if ($response->getStatusCode() !== 200) {
                throw new \Exception('fail to get released information');
            }

            $lines = explode("\n", $response->getBody()->getContents());
            $this->coreVersions = Collection::make($lines)->map(function ($line) {
                return basename(trim($line), '.zip');
            })->filter()->uniqueStrict()->sort('version_compare')->values()->all();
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
        return Collection::make($this->coreVersions())
            ->filter(function ($version) {
                return version_compare($version, __XE_VERSION__, '>');
            })->values()->all();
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
        if (!$this->filesystem->isDirectory($dir)) {
            $this->filesystem->makeDirectory($dir, 0755, true);
        }

        $file = $this->getFileName($ver);
        $filepath = $dir.'/'.$file;
        $response = $this->getHttpClient()->request(
            'GET',
            'http://start.xpressengine.io/download/'.$file,
            ['sink' => $filepath, 'connect_timeout' => 5, 'timeout' => 300]
        );

        if ($response->getStatusCode() !== 200) {
            throw new \Exception("fail to download zip file [$file]");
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
        return 'changed.'. $ver . '.zip';
    }

    /**
     * Get http client.
     *
     * @return \GuzzleHttp\Client
     */
    protected function getHttpClient()
    {
        return new \GuzzleHttp\Client();
    }
}
