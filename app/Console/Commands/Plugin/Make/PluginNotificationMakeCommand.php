<?php

/**
 * Class PluginNotificationMakeCommand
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
use App\Console\Commands\Plugin\Make\Concerns\ResolvesPluginMailView;
use Illuminate\Foundation\Console\NotificationMakeCommand as BaseCommand;

/**
 * Class PluginNotificationMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginNotificationMakeCommand extends BaseCommand
{
    use HandlesVoidPluginGenerator;
    use ResolvesPluginMailView;

    protected $name = 'plugin:make:notification';

    protected function writeMarkdownTemplate()
    {
        $path = $this->viewPath(str_replace('.', '/', $this->getView()).'.blade.php');

        if ($this->files->exists($path)) {
            $this->components->error(sprintf('Markdown view [%s] already exists.', $path));

            return;
        }

        parent::writeMarkdownTemplate();
    }
}
