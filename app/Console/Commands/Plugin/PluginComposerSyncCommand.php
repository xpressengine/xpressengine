<?php

/**
 * PluginComposerSyncCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
namespace App\Console\Commands\Plugin;

use Exception;
use Illuminate\Console\Command;
use Xpressengine\Plugin\Composer\ComposerFileWriter;

/**
 * Class PluginComposerSyncCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class PluginComposerSyncCommand extends Command
{
    /**
     * The console command name.
     * php artisan plugin:sync-composer
     *
     * @var string
     */
    protected $signature = 'plugin:sync-composer';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Sync plugins' composer.json with real plugin list";

    /**
     * Execute the console command.
     *
     * @param ComposerFileWriter $writer ComposerFileWriter
     * @return void
     * @throws Exception
     */
    public function handle(ComposerFileWriter $writer)
    {
        $writer->load(true);
        $writer->reset()->write(true);

        $this->output->success(
            'The installation information of the plug-in was synchronized with the composer file('.$writer->getPath().').',
        );
    }
}
