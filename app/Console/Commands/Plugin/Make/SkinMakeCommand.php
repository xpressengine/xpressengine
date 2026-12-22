<?php

/**
 * SkinMakeCommand.php
 *
 * PHP version 7
 *
 * @category    Command
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Console\Commands\Plugin\Make;

use Exception;

/**
 * Class SkinMakeCommand
 *
 * @category    Command
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class SkinMakeCommand extends ComponentMakeCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:skin
                        {plugin : The plugin where the skin will be located}
                        {name : The name of skin to create}
                        {target : The target id of this skin}
                        {--id= : The identifier of skin. default "<plugin>@<name>"}
                        {--path= : The path of skin. Enter the path to under the plugin. ex) SomeDir/SkinDir}
                        {--class= : The class name of skin. default "<name>Skin"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new skin of XpressEngine';

    /**
     * The type of component
     *
     * @var string
     */
    protected $componentType = 'skin';

    protected $componentLabel = 'skin';

    /**
     * Get default path for component.
     *
     * @return string
     */
    protected function getDefaultPath()
    {
        return 'Skins/'.studly_case($this->argument('name'));
    }

    /**
     * Get class name.
     *
     * @return string
     */
    protected function getClassName()
    {
        return $this->option('class') ?: studly_case($this->argument('name')).'Skin';
    }

    protected function getComponentId()
    {
        return $this->getSkinId();
    }

    protected function getSkinId()
    {
        $id = $this->getSkinTarget().'/skin/'.$this->getLocalId();

        if (app('xe.skin')->get($id) !== null) {
            throw new Exception("Skin[{$id}] already exists.");
        }

        return $id;
    }

    /**
     * Get target.
     *
     * @return string
     */
    protected function getSkinTarget()
    {
        return $this->argument('target');
    }

    /**
     * Make file for plugin by stub.
     *
     * @param array $attr attributes
     * @return void
     * @throws Exception
     */
    protected function makeUsable($attr)
    {
        $plugin = $attr['plugin'];
        $path = $plugin->getPath($attr['path']);

        $this->makeSkinClass($attr);

        $this->moveStub($path.'/info.stub', $path.'/info.php');
        $this->moveStub($path.'/views/index.blade.stub', $path.'/views/index.blade.php');
        $this->moveStub($path.'/views/widget.blade.stub', $path.'/views/widget.blade.php');
    }

    /**
     * Make skin class.
     *
     * @param array $attr attributes
     * @return void
     * @throws Exception
     */
    protected function makeSkinClass($attr)
    {
        $plugin = $attr['plugin'];
        $path = $plugin->getPath($attr['path']);

        $search = [
            'DummyNamespace',
            'DummyClass',
            'DummyPluginId',
            'DummySkinDirname',
        ];

        $replace = [
            $attr['namespace'],
            $attr['className'],
            $attr['plugin']->getId(),
            $attr['path'],
        ];

        $this->buildFile($path.'/skin.stub', $search, $replace, $plugin->getPath($attr['file']));
    }

    /**
     * Get stub path.
     *
     * @return string
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/skin';
    }
}
