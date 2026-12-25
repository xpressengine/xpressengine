<?php

/**
 * Class PluginFactoryMakeCommand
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
use Illuminate\Database\Console\Factories\FactoryMakeCommand as BaseCommand;
use Illuminate\Support\Stringable;

/**
 * Class PluginFactoryMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginFactoryMakeCommand extends BaseCommand
{
    use ResolvesPluginTarget;

    protected $name = 'plugin:make:factory';

    protected function resolveStubPath($stub)
    {
        $custom = $this->laravel->basePath(trim($stub, '/'));

        return file_exists($custom) ? $custom : __DIR__.'/stubs/factory.stub';
    }

    protected function getPath($name)
    {
        // Laravel의 factory 명령은 Database/Factories 네임스페이스를 강제하므로 전용 경로 규칙을 따른다.
        $name = (new Stringable($name))
            ->replaceFirst($this->rootNamespace(), '')
            ->finish('Factory')
            ->value();

        $factoryClass = $this->rootNamespace().'Database\\Factories\\'.trim($name, '\\');

        return $this->pluginMakeContext->classFilePath(
            $this->resolvePluginEntity(),
            $factoryClass,
        );
    }

    protected function buildClass($name)
    {
        $class = parent::buildClass($name);

        $factoryNamespace = $this->rootNamespace().'Database\\Factories';

        return str_replace(
            'namespace Database\\Factories',
            'namespace '.$factoryNamespace,
            $class,
        );
    }
}
