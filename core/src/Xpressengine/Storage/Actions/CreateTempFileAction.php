<?php

/**
 * Class CreateTempFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Actions;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Throwable;
use Xpressengine\Storage\Support\TempFile;

/**
 * Class CreateTempFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class CreateTempFileAction
{
    public function __construct(
        private Filesystem $filesystem,
    ) {
    }

    public function create(string $content, string $tempFilePrefix): TempFile
    {
        $temporaryPathname = $this->pathname($tempFilePrefix);

        try {
            throw_if(
                $this->filesystem->put($temporaryPathname, $content) !== strlen($content),
                RuntimeException::class,
                'Failed to write complete temporary file content.',
            );
        } catch (Throwable $error) {
            try {
                $this->filesystem->delete($temporaryPathname);
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }

            throw $error;
        }

        return new TempFile($temporaryPathname, $this->filesystem);
    }

    public function pathname(string $tempFilePrefix): string
    {
        $temporaryPathname = tempnam(sys_get_temp_dir(), $tempFilePrefix);

        if ($temporaryPathname === false) {
            throw new RuntimeException('Failed to create temporary file path.');
        }

        return $temporaryPathname;
    }
}
