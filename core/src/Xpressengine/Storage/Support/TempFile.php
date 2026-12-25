<?php

/**
 * Class TempFile
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Support;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File as BaseFile;

/**
 * Class TempFile
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TempFile extends BaseFile
{
    protected Filesystem $filesystem;

    public function __construct(string $path, ?Filesystem $filesystem = null, bool $checkPath = true)
    {
        parent::__construct($path, $checkPath);

        $this->filesystem = $filesystem ?: new Filesystem();
    }

    public function __destruct()
    {
        $this->destroy();
    }

    public function destroy(): void
    {
        if ($this->filesystem->isFile($this->getPathname())) {
            $this->filesystem->delete($this->getPathname());
        }
    }
}
