<?php

/**
 * Class PluginConfigMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Make;

use App\Console\Commands\Plugin\Make\Concerns\ResolvesPluginTarget;
use Illuminate\Foundation\Console\ConfigMakeCommand;
use Illuminate\Support\Str;

/**
 * Class PluginConfigMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginConfigMakeCommand extends ConfigMakeCommand
{
    use ResolvesPluginTarget;

    protected $name = 'plugin:make:config';

    protected function getPath($name): string
    {
        $configFileName = Str::finish((string) $this->argument('name'), '.php');

        return $this->pluginMakeContext->configPath(
            $this->resolvePluginEntity(),
            $configFileName,
        );
    }
}
