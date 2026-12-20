<?php

/**
 * Class UrlMaker
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Support;

use Closure;
use Illuminate\Contracts\Routing\UrlGenerator;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Stores\FilesystemConfigStore;

/**
 * Class UrlMaker
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class UrlMaker
{
    private const string DOWNLOAD_ROUTE_NAME = 'file.path';

    private UrlGenerator $urlGenerator;

    private FilesystemConfigStore $filesystemConfigStore;

    public function __construct(UrlGenerator $urlGenerator, FilesystemConfigStore $filesystemConfigStore)
    {
        $this->urlGenerator = $urlGenerator;
        $this->filesystemConfigStore = $filesystemConfigStore;
    }

    public function url(File $file, ?Closure $callback = null): string
    {
        $fileUrl = $this->getUrl($file) ?: $this->route($file);

        if ($callback !== null) {
            call_user_func_array($callback, [$file, &$fileUrl]);
        }

        return $fileUrl;
    }

    public function route(File $file): string
    {
        return $this->urlGenerator->route(self::DOWNLOAD_ROUTE_NAME, [
            'id' => $file->getKey(),
        ]);
    }

    private function publicDiskUrl(File $file): ?string
    {
        $diskConfig = $this->diskConfig(
            $file->disk,
        );

        if (isset($diskConfig['url']) === true) {
            return $this->urlGenerator->asset(
                rtrim($diskConfig['url'], '/').'/'.ltrim($file->getPathname(), '/'),
            );
        }

        return null;
    }

    private function getUrl(File $file): ?string
    {
        return $this->publicDiskUrl($file);
    }

    private function diskConfig($diskName): array
    {
        return $this->filesystemConfigStore->disk((string) $diskName);
    }
}
