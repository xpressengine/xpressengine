<?php

/**
 * Class UiObjectListCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Component\Types
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Component\Types;

use App\Console\Commands\Component\TypedComponentListCommand;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

/**
 * Class UiObjectListCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Component\Types
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('component:uiobject:list {--json : Display the result as JSON}')]
#[Description('List registered XpressEngine UIObject components')]
final class UiObjectListCommand extends TypedComponentListCommand
{
    protected string $componentType = 'uiobject';
}
