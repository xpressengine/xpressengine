<?php

/**
 * DynamicFieldSkinMakeCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
namespace App\Console\Commands\Plugin\Make;

use Exception;

/**
 * Class DynamicFieldSkinMakeCommand
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class DynamicFieldSkinMakeCommand extends ComponentMakeCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:fieldSkin
                        {plugin : The plugin where the skin will be located}
                        {name : The name of skin to create}
                        {dynamic_field_id : DynamicField id of this skin}
                        {--id= : The identifier of skin. default "<plugin>@<name>"}
                        {--path= : The path of skin. Enter the path to under the plugin. ex) SomeDir/SkinDir}
                        {--class= : The class name of skin. default "<name>FieldSkin"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new DynamicFieldSkin of XpressEngine';

    /**
     * The type of component
     *
     * @var string
     */
    protected $componentType = 'fieldSkin';

    protected $componentLabel = 'dynamic skin';

    /**
     * Get default path for component.
     *
     * @return string
     */
    protected function getDefaultPath()
    {
        return 'DynamicFieldSkins/'.studly_case($this->argument('name'));
    }

    /**
     * @return string
     */
    protected function getClassName()
    {
        return $this->option('class') ?: studly_case($this->argument('name'));
    }

    protected function getComponentId()
    {
        $target = $this->getSkinTarget();
        $handler = app('xe.dynamicField');

        if (! $handler->hasDynamicField($target)) {
            throw new Exception("DynamicField[{$target}] doesn't exist.");
        }

        $id = $target.'/fieldSkin/'.$this->getLocalId();

        if ($handler->hasDynamicField($id)) {
            throw new Exception("DynamicFieldSkin[{$id}] already exists.");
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
        return $this->argument('dynamic_field_id');
    }

    /**
     * Make file for plugin by stub.
     *
     * @param Fluent|array $attr
     * @return void
     * @throws Exception
     */
    protected function makeUsable($attr)
    {
        $plugin = $attr['plugin'];
        $path = $plugin->getPath($attr['path']);

        $this->makeFieldClass($attr);

    }

    /**
     * Make class file.
     *
     * @param Fluent|array $attr
     * @return void
     * @throws Exception
     */
    protected function makeFieldClass($attr)
    {
        $plugin = $attr['plugin'];
        $path = $plugin->getPath($attr['path']);

        $search = [
            'DummyNamespace',
            'DummyClass',
            'DummyPluginId',
            'DummyFieldDirname',
            'DummyName',
        ];

        $replace = [
            $attr['namespace'],
            $attr['className'],
            $attr['plugin']->getId(),
            str_replace('/', '.', $attr['path']),
            addcslashes($attr['title'], "'\\"),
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
        return __DIR__.'/stubs/dynamicFieldSkin';
    }
}
