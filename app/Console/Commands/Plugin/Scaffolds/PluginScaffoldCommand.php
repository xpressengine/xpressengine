<?php

/**
 * Class PluginScaffoldCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Scaffolds;

use App\Console\Commands\Plugin\PluginOperationCommand;
use Exception;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class PluginScaffoldCommand
 *
 * 플러그인과 컴포넌트 scaffold 명령이 공유하는 파일 생성 기능을 제공한다.
 *
 * - stub 디렉터리를 대상 경로로 복사한다.
 * - 생성된 파일의 placeholder 치환과 이동을 처리한다.
 * - 플러그인 작업 생명주기와 Composer 실행은 상위 명령에 위임한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Scaffolds
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class PluginScaffoldCommand extends PluginOperationCommand
{
    protected Filesystem $filesystem;

    protected bool $preserveStubDirectory = false;

    public function __construct(
        Filesystem $filesystem,
        Operator $operator,
        PluginHandler $pluginHandler,
        PluginProvider $pluginProvider,
    ) {
        parent::__construct($operator, $pluginHandler, $pluginProvider);
        $this->filesystem = $filesystem;
    }

    /**
     * 대상 경로가 비어 있을 때만 stub 디렉터리를 복사한다.
     *
     * @throws Exception
     */
    protected function copyStubDirectory(string $path): void
    {
        $this->preserveStubDirectory = $this->filesystem->isDirectory($path);

        if ($this->preserveStubDirectory && ! $this->filesystem->isEmptyDirectory($path)) {
            throw new Exception("Destination path [{$path}] already exists and is not an empty directory.");
        }

        try {
            if (! $this->filesystem->copyDirectory($this->getStubPath(), $path)) {
                throw new RuntimeException("Unable to create directory[{$path}]. please check permission.");
            }
        } catch (Throwable $e) {
            $this->filesystem->deleteDirectory($path, $this->preserveStubDirectory);

            throw $e;
        }
    }

    /**
     * scaffold 원본 stub 디렉터리 경로를 반환한다.
     *
     * 기존 플러그인 명령이 return type 없이 이 메서드를 오버라이드하므로 native return type을 강제하지 않는다.
     */
    abstract protected function getStubPath();

    /**
     * 생성된 파일의 placeholder를 치환하고 필요한 경우 대상 경로로 이동한다.
     *
     * @throws FileNotFoundException
     */
    protected function buildFile(
        string $file,
        array $search,
        array $replace,
        ?string $to = null,
    ): void {
        $code = strtr($this->filesystem->get($file), array_combine($search, $replace));

        if ($this->filesystem->put($file, $code) !== strlen($code)) {
            throw new RuntimeException("Unable to write [{$file}].");
        }

        if ($to) {
            $this->moveStub($file, $to);
        }
    }

    protected function moveStub(string $file, string $to): void
    {
        if (! $this->filesystem->move($file, $to)) {
            throw new RuntimeException("Unable to move [{$file}] to [{$to}].");
        }
    }

    protected function validateIdentifier(string $name): void
    {
        if (! preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/D', $name)) {
            throw new InvalidArgumentException("Invalid PHP identifier [{$name}].");
        }
    }
}
