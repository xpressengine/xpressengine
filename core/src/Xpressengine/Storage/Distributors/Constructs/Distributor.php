<?php

/**
 * Interface Distributor
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Distributors\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Distributors\Constructs;

use Symfony\Component\HttpFoundation\File\File as BaseFile;

/**
 * Interface Distributor
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Distributors\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface Distributor
{
    public function allot(BaseFile $file): string;
}
