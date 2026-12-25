<?php
/**
 * Class Board
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin\Sample
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @copyright 2019 Copyright XEHub Corp. <https://www.xpressengine.com/>
 */

namespace Xpressengine\Tests\Plugin\Sample;

use Illuminate\Support\Facades\View;

/**
 * Class Board
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin\Sample
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Board
{

    /**
     * @var Board
     */
    static protected $singleton;

    static public function getInstance()
    {
        return self::$singleton = new static();
    }

    final private function __construct()
    {
    }

    public function getSetting($bid)
    {
        return View::make('hello');
    }

    public function getList($bid)
    {

        if ($bid === null) {
            return 'bid가 없네...';
        }

        return 'hi, '.$bid;
    }

    public function getWrite($bid)
    {
        return 'write post!';
    }
}
