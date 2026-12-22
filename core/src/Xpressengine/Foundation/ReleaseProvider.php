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
     * @throws \Exception
     */
    public function getLatestCoreVersion()
    {
        $versions = $this->coreVersions();

        // 이전 릴리스만 있으면 관리 화면에서 버전 충돌을 표시할 수 있어야 한다.
        return $versions === [] ? __XE_VERSION__ : $versions[array_key_last($versions)];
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

            $versions = [];

            foreach (preg_split('/\r\n?|\n/', $response->getBody()->getContents()) as $line) {
                $version = basename(trim($line), '.zip');

                if ($version !== '') {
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
