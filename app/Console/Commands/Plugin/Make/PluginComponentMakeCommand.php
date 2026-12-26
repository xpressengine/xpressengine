<?php

/**
 * Class PluginComponentMakeCommand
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

use App\Console\Commands\Plugin\Make\Concerns\HandlesVoidPluginGenerator;
use Illuminate\Foundation\Console\ComponentMakeCommand as BaseCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Str;

/**
 * Class PluginComponentMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginComponentMakeCommand extends BaseCommand
{
    use HandlesVoidPluginGenerator;

    private const int VIEW_DIRECTORY_MODE = 0755;

    protected $name = 'plugin:make:component';

    protected function writeView(): void
    {
        $path = $this->pluginMakeContext->viewPath(
            $this->resolvePluginEntity(),
            $this->getView(),
        );

        // 생성 대상 디렉터리가 없을 때만 생성하며 권한값은 상수로 중앙 관리한다.
        if (! $this->files->isDirectory(dirname($path))) {
            $this->files->makeDirectory(
                dirname($path),
                self::VIEW_DIRECTORY_MODE,
                true,
                true,
            );
        }

        // 기존 view가 있을 때는 `--force` 옵션이 없는 한 덮어쓰지 않고 중단한다.
        if ($this->files->exists($path) && ! $this->option('force')) {
            $this->components->error('View already exists.');

            return;
        }

        $quote = Inspiring::quotes()->random();

        $viewContents = <<<BLADE
            <div>
                <p>{$quote}</p>
            </div>
        BLADE;

        file_put_contents($path, $viewContents);

        $this->components->info(
            sprintf('%s [%s] created successfully.', 'View', $path),
        );
    }

    protected function buildClass($name)
    {
        if ($this->option('inline')) {
            return parent::buildClass($name);
        }

        $class = parent::buildClass($name);

        $defaultViewCall = "view('".$this->getView()."')";

        $pluginViewName = Str::of($this->getView())
            ->prepend($this->resolvePluginEntity()->getId().'::')
            ->toString();

        return str_replace(
            $defaultViewCall,
            "view('{$pluginViewName}')",
            $class,
        );
    }
}
