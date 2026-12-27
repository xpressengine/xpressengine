<?php

/**
 * Class PluginDeactivate
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Symfony\Component\Console\Output\OutputInterface;
use Xpressengine\Plugin\Dependencies\PluginDeactivator;
use Xpressengine\Support\LogMasker;

/**
 * Class PluginDeactivate
 *
 * 선택한 플러그인을 검사한 뒤 의존하는 플러그인부터 비활성화한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:deactivate
    {plugin* : The plugin to deactivate.}')]
#[Description('Deactivate a plugin of XpressEngine')]
final class PluginDeactivate extends PluginOperationCommand
{
    public function handle(): int
    {
        $deactivator = new PluginDeactivator(
            $this->pluginHandler,
        );

        $result = $deactivator->deactivate(
            $this->argument('plugin'),
        );

        $this->output->writeln(
            LogMasker::mask($result->message()),
            OutputInterface::OUTPUT_RAW,
        );

        return $result->succeeded() ? self::SUCCESS : self::FAILURE;
    }
}
