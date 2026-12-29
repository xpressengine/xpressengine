<?php

/**
 * Class PluginComposerSync
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin;

use App\Console\Commands\Concerns\UsesDoctorPreflight;
use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use LogicException;
use Xpressengine\Plugin\Composer\ComposerFileWriter;

/**
 * Class PluginComposerSync
 *
 * 플러그인 설치 정보를 composer.plugins.json 파일과 동기화한다.
 *
 * - 현재 플러그인 목록을 ComposerFileWriter에 위임해 composer 파일로 재작성한다.
 * - 동기화가 끝난 composer 파일 경로를 콘솔에 안내한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:sync-composer')]
#[Description("Sync plugins' composer.json with real plugin list")]
final class PluginComposerSync extends Command
{
    use UsesDoctorPreflight;

    /**
     * 실제 플러그인 목록을 기준으로 composer.plugins.json 파일을 재작성한다.
     *
     * @throws Exception
     */
    public function handle(ComposerFileWriter $composerFileWriter): int
    {
        if (! $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Plugin composer sync preflight failed. Resolve doctor errors and retry.',
            throwOnFailure: false,
        )) {
            return self::FAILURE;
        }

        /** @var string|null $syncedComposerFilePath */
        $syncedComposerFilePath = null;

        $this->components->task(
            'Sync plugin composer file',
            function () use ($composerFileWriter, &$syncedComposerFilePath): void {
                $syncedComposerFilePath = $this->syncPluginComposerFile(
                    $composerFileWriter,
                );
            },
        );

        // task 콜백이 정상 종료되어도 writer가 파일 경로를 못 돌려주면 결과 안내를 할 수 없습니다.
        if (blank($syncedComposerFilePath)) {
            throw new LogicException(
                message: 'Plugin composer file path was not resolved.',
            );
        }

        $this->displayComposerSyncResult(
            $syncedComposerFilePath,
        );

        return self::SUCCESS;
    }

    /**
     * ComposerFileWriter를 초기화한 뒤 현재 플러그인 설치 정보를 파일에 쓴다.
     *
     * @throws Exception
     */
    private function syncPluginComposerFile(ComposerFileWriter $composerFileWriter): string
    {
        $composerFileWriter->load(true);
        $composerFileWriter
            ->reset()
            ->write(true);

        return $composerFileWriter->getPath();
    }

    /**
     * 동기화된 composer 파일 위치를 사용자에게 출력한다.
     */
    private function displayComposerSyncResult(string $composerFilePath): void
    {
        $this->components->info(
            'The installation information of the plug-in was synchronized with the composer file('.
            $composerFilePath.
            ').',
        );
    }
}
