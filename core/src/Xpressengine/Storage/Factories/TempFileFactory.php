<?php

/**
 * Class TempFileFactory
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Factories;

use Illuminate\Filesystem\Filesystem;
use Xpressengine\Storage\Actions\CreateTempFileAction;
use Xpressengine\Storage\Support\TempFile;

/**
 * Class TempFileFactory
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TempFileFactory
{
    protected array $createdFiles = [];

    protected CreateTempFileAction $createTempFileAction;

    protected string $tempFilePrefix;

    public function __construct(
        CreateTempFileAction $createTempFileAction,
        string $tempFilePrefix = 'storage',
    ) {
        $this->createTempFileAction = $createTempFileAction;
        $this->tempFilePrefix = $tempFilePrefix;
    }

    public function create(string $content): TempFile
    {
        $temporaryFile = $this->createTempFileAction->create(
            $content,
            $this->tempFilePrefix,
        );

        $this->createdFiles[$temporaryFile->getPathname()] = $temporaryFile;

        return $temporaryFile;
    }

    public function destroyCreatedFiles(): void
    {
        foreach ($this->createdFiles as $pathname => $file) {
            if ($file !== null) {
                $file->destroy();
            } else {
                (new Filesystem())->delete($pathname);
            }
        }
        $this->createdFiles = [];
    }

    public function getTempPathname(): string
    {
        $pathname = $this->createTempFileAction->pathname($this->tempFilePrefix);
        $this->createdFiles[$pathname] = null;

        return $pathname;
    }
}
