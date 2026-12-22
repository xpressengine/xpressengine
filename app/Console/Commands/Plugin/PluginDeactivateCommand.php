<?php

/**
 * PluginDeactivateCommand.php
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

/**
 * Class PluginDeactivateCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class PluginDeactivateCommand extends PluginCommand
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'plugin:deactivate
                        {plugin* : The plugin to deactivate.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deactivate a plugin of XpressEngine';

    /**
     * Execute the console command.
     *
     * @return void
     * @throws Exception
     */
    public function handle()
    {
        $plugins = $this->handler->getPlugins()->getList($this->argument('plugin'));

        foreach ($plugins as $id => $plugin) {
            if ($plugin === null) {
                throw new Exception('Plugin not found : '.$id);
            }

            if ($plugin->isActivated()) {
                $this->line("Deactivating {$id}");
                $this->handler->deactivatePlugin($plugin->getId());
                $this->output->success("{$id} is deactivated");
            } else {
                $this->output->success("{$id} is already deactivated");
            }
        }
    }
}
