<?php

/**
 * Class SkinMake
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands;

use App\Console\Commands\Plugin\Scaffolds\SkinMake as ScaffoldSkinMake;
use Illuminate\Filesystem\Filesystem;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class SkinMake
 *
 * 기존 플러그인이 상속하는 클래스 이름을 유지하되 make:skin 명령은 한 번만 등록한다.
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinMake extends ScaffoldSkinMake
{
    protected Filesystem $files;

    public function __construct(
        Filesystem $filesystem,
        Operator $operator,
        PluginHandler $pluginHandler,
        PluginProvider $pluginProvider,
    ) {
        parent::__construct($filesystem, $operator, $pluginHandler, $pluginProvider);
        $this->files = $filesystem;
    }

    protected function resolveComponentTitleInput(): string
    {
        return $this->getTitleInput();
    }

    protected function getComponentName()
    {
        return $this->resolveComponentNameInput();
    }

    protected function getTitleInput()
    {
        return parent::resolveComponentTitleInput();
    }
}
