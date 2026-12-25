<?php

/**
 * Class TrashManager
 *
 * @category    Trash
 * @package     Xpressengine\Trash
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Trash;

use Closure;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Register\Container;
use Xpressengine\Trash\Exceptions\InvalidRecycleBinException;
use Xpressengine\Trash\Exceptions\NotFoundRecycleBinException;

/**
 * Class TrashManager
 *
 * @category    Trash
 * @package     Xpressengine\Trash
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TrashManager
{
    public const string REGISTER_KEY = 'trash';

    protected $register;

    protected $conn;

    public function __construct(Container $register, VirtualConnectionInterface $conn)
    {
        $this->register = $register;
        $this->conn = $conn;
        $this->register->set(self::REGISTER_KEY, []);
    }

    public function register($className)
    {
        $this->register->push(self::REGISTER_KEY, $className);
    }

    public function gets()
    {
        return $this->register->get(self::REGISTER_KEY);
    }

    public function get($name)
    {
        $names = $this->bins();

        if (empty($names[$name])) {
            throw new NotFoundRecycleBinException();
        }

        return $names[$name];
    }

    public function bins()
    {
        $bins = [];

        foreach ($this->gets() as $bin) {
            $bins[$bin::name()] = $bin;
        }

        return $bins;
    }

    public function clean($bins = [], ?Closure $callback = null)
    {
        if ($bins == []) {
            $bins = $this->gets();
        }

        foreach ($bins as $bin) {
            if (is_subclass_of($bin, RecycleBinInterface::class) === false) {
                throw new InvalidRecycleBinException();
            }
        }

        foreach ($bins as $bin) {
            $bin::clean();

            if ($callback != null) {
                call_user_func_array($callback, []);
            }
        }
    }
}
