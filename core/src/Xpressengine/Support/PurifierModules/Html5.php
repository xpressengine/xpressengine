<?php

/**
 * Class Html5
 *
 * @category    Support
 * @package     Xpressengine\Support\PurifierModules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support\PurifierModules;

use HTMLPurifier_Config;
use HTMLPurifier_HTMLModule;

/**
 * Class Html5
 *
 * HTML5 태그 지원
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Html5 extends HTMLPurifier_HTMLModule
{
    public $name = 'HTML5';

    /**
     * setup Add HTML5 tags
     *
     * @see http://htmlpurifier.org/doxygen/html/classHTMLPurifier__Config.html
     * @param HTMLPurifier_Config $config config
     *
     * @return void
     */
    public function setup($config)
    {
        $this->addElement('video', 'Block', 'Flow', 'Common', [
            'src' => 'URI',
            'width' => 'Length',
            'height' => 'Length',
            'controls' => 'Bool',
            'reload' => 'Bool',
        ]);
        $this->addElement('audio', 'Block', 'Flow', 'Common', [
            'src' => 'URI',
            'controls' => 'Bool',
        ]);
        $this->addElement('source', 'Block', 'Empty', 'Common', [
            'src' => 'URI',
            'type' => 'Text',
        ]);
    }
}
