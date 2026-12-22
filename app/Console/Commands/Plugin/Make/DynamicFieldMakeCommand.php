<?php

/**
 * DynamicFieldMakeCommand.php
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
 * Class DynamicFieldMakeCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class DynamicFieldMakeCommand extends ComponentMakeCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:field
                        {plugin : The plugin where the skin will be located}
                        {name : The name of skin to create}
                        {--id= : The identifier of skin. default "<plugin>@<name>"}
                        {--path= : The path of skin. Enter the path to under the plugin. ex) SomeDir/SkinDir}
                        {--class= : The class name of skin. default "<name>Field"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new DynamicField of XpressEngine';

    /**
     * The type of component.
     *
     * @var string
     */
    protected $componentType = 'fieldType';

    protected $componentLabel = 'dynamic field';

    /**
     * Get default path for component.
     *
     * @return string
     */
    protected function getDefaultPath()
    {
        return 'DynamicFields/'.studly_case($this->argument('name'));
    }

    /**
     * Get class name.
     *
     * @return string
     */
    protected function getClassName()
    {
        return $this->option('class') ?: studly_case($this->argument('name')).'Field';
    }

    protected function getComponentId()
    {
        $id = 'fieldType/'.$this->getLocalId();

        if (app('xe.dynamicField')->hasDynamicField($id)) {
            throw new Exception("DynamicField[{$id}] already exists.");
        }

        return $id;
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

        $this->moveStub($path.'/info.stub', $path.'/info.php');
        $this->moveStub($path.'/views/setting.blade.stub', $path.'/views/setting.blade.php');
    }

    /**
     * Make dynamic field class.
     *
     * @param Fluent|array $attr attributes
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
            'DummyDescription',
        ];

        $replace = [
            $attr['namespace'],
            $attr['className'],
            $attr['plugin']->getId(),
            $attr['path'],
            addcslashes($attr['title'], "'\\"),
            addcslashes($attr['description'], "'\\"),
        ];

        $this->buildFile($path.'/field.stub', $search, $replace, $plugin->getPath($attr['file']));
    }

    /**
     * Get stub path.
     *
     * @return string
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/dynamicField';
    }
}
