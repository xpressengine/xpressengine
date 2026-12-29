<?php

/**
 * Class IdentifierGenerator
 *
 * @category    Menu
 * @package     Xpressengine\Menu\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Menu\Repositories;

use Xpressengine\Keygen\Keygen;

/**
 * Class IdentifierGenerator
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class IdentifierGenerator
{
    /**
     * @var Keygen
     */
    public $keygen;

    /**
     * IdentifierGenerator constructor.
     *
     * @param Keygen $keygen Key generator instance
     */
    public function __construct(Keygen $keygen)
    {
        $this->keygen = $keygen;
    }

    /**
     * Generate new key
     *
     * @return string
     */
    public function generateId()
    {
        $newId = substr($this->keygen->generate(), 0, 8);

        if (! preg_match('/[^0-9]/', $newId)) {
            $newId = $this->generateId();
        }

        return $newId;
    }
}
