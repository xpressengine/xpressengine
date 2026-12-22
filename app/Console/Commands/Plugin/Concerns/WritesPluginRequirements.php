<?php

/**
 * Trait WritesPluginRequirements
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Concerns;

use Xpressengine\Foundation\Operations\PluginOperation;
use Xpressengine\Plugin\Composer\ComposerFileWriter;

/**
 * Trait WritesPluginRequirements
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
trait WritesPluginRequirements
{
    /**
     * plugin composer 파일에 등록된 플러그인 제어정보를 require에 적용한다.
     *
     * @param PluginOperation $operation plugin operation
     * @return void
     */
    protected function applyRequire(PluginOperation $operation): void
    {
        $composerFileWriter = $this->resolveComposerFileWriter();
        // The singleton may have been used by an earlier Artisan operation.
        $composerFileWriter->load(true);

        $installs = $operation->getInstall();

        foreach ($installs as $name => $version) {
            $composerFileWriter->addRequire($name, $version);
        }

        $updates = $operation->getUpdate();

        foreach ($updates as $name => $version) {
            $composerFileWriter->addRequire($name, $version);
        }

        $uninstalls = $operation->getUninstall();

        foreach ($uninstalls as $name) {
            $composerFileWriter->removeRequire($name);
        }

        $composerFileWriter->setUpdateMode(array_keys($installs + $updates));
        $composerFileWriter->write();
    }

    /**
     * 플러그인 정보를 변경 이전으로 복구.
     *
     * @return void
     */
    protected function rollbackRequire(): void
    {
        $this->resolveComposerFileWriter()->rollback();
    }

    /**
     * Return ComposerFileWriter instance.
     *
     * @return ComposerFileWriter
     */
    protected function resolveComposerFileWriter(): ComposerFileWriter
    {
        return app(ComposerFileWriter::class);
    }
}
