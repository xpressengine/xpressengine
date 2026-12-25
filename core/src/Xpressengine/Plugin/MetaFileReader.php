<?php

/**
 * Class MetaFileReader
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Plugin;

/**
 * Class MetaFileReader
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MetaFileReader
{
    public function __construct(protected string $defaultFileName)
    {
    }

    public function read(string $path, ?string $fileName = null): mixed
    {
        return $this->decode($this->readContents($path, $fileName));
    }

    /**
     * Read the original bytes so a manifest can hash and decode the same snapshot.
     */
    public function readContents(string $directory, ?string $fileName = null): ?string
    {
        $filePath = $directory.'/'.($fileName ?? $this->defaultFileName);

        if (! is_file($filePath)) {
            return null;
        }

        $contents = file_get_contents($filePath);

        return $contents === false ? null : $contents;
    }

    /**
     * Decode a snapshot previously read by readContents().
     */
    public function decode(?string $contents): mixed
    {
        return $contents === null ? null : json_decode($contents, true);
    }
}
