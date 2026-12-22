<?php

/**
 * ThemeMakeCommand.php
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
 * Class ThemeMakeCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class ThemeMakeCommand extends ComponentMakeCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:theme
                        {plugin : The plugin where the theme will be located}
                        {name : The name of theme to create}
                        {--id= : The identifier of theme. default "<plugin>@<name>"}
                        {--path= : The path of theme. Enter the path to under the plugin. ex) SomeDir/ThemeDir}
                        {--class= : The class name of theme. default "<name>Theme"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new theme of XpressEngine';

    /**
     * The type of component.
     *
     * @var string
     */
    protected $componentType = 'theme';

    protected $componentLabel = 'theme';

    /**
     * Get default path for component.
     *
     * @return string
     */
    protected function getDefaultPath()
    {
        return 'Themes/'.studly_case($this->argument('name'));
    }

    /**
     * Get class name.
     *
     * @return string
     */
    protected function getClassName()
    {
        return $this->option('class') ?: studly_case($this->argument('name')).'Theme';
    }

    protected function getComponentId()
    {
        $id = 'theme/'.$this->getLocalId();

        if (app('xe.theme')->getTheme($id) !== null) {
            throw new Exception("Theme[{$id}] already exists.");
        }

        return $id;
    }

    /**
     * Make file for plugin by stub.
     *
     * @param Fluent|array $attr attributes
     * @return void
     * @throws Exception
     */
    protected function makeUsable($attr)
    {
        $plugin = $attr['plugin'];
        $path = $plugin->getPath($attr['path']);

        $this->makeThemeClass($attr);

        $this->moveStub($path.'/info.stub', $path.'/info.php');
        $this->moveStub($path.'/views/gnb.blade.stub', $path.'/views/gnb.blade.php');
        $this->moveStub($path.'/views/theme.blade.stub', $path.'/views/theme.blade.php');
    }

    /**
     * Make theme class.
     *
     * @param Fluent|array $attr attributes
     * @return void
     * @throws Exception
     */
    protected function makeThemeClass($attr)
    {
        $plugin = $attr['plugin'];
        $path = $plugin->getPath($attr['path']);

        $search = [
            'DummyNamespace',
            'DummyClass',
            'DummyPluginId',
            'DummyThemeDirname',
        ];

        $replace = [
            $attr['namespace'],
            $attr['className'],
            $attr['plugin']->getId(),
            $attr['path'],
        ];

        $this->buildFile($path.'/theme.stub', $search, $replace, $plugin->getPath($attr['file']));
    }

    /**
     * Get stub path.
     *
     * @return string
     */
    protected function getStubPath()
    {
        return __DIR__.'/stubs/theme';
    }
}
