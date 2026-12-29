<?php

/**
 * Class RegisterFormPart
 *
 * @category    User
 * @package     Xpressengine\User\Parts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Parts;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use Xpressengine\Http\Request;
use Xpressengine\Support\ValidatesRequestsTrait;

/**
 * Class RegisterFormPart
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class RegisterFormPart
{
    use ValidatesRequestsTrait {
        ValidatesRequestsTrait::validate as traitValidate;
    }

    public const string ID = '';

    public const string NAME = '';

    public const string DESCRIPTION = '';

    protected $request;

    protected static $implicit = false;

    protected static $view = '';

    protected static $resolver;

    protected static $container;

    protected $skinKey = 'user/auth';

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function render()
    {
        try {
            $content = $this->getSkin()->setView(static::$view)->setData($this->data())->render();
        } catch (InvalidArgumentException $e) {
            if (! $file = $this->getDefaultFile()) {
                throw $e;
            }

            $content = $this->getSkin()->setFile($file)->setData($this->data())->render();
        }

        return new HtmlString($content);
    }

    public function getDefaultFile()
    {
        return null;
    }

    public static function isImplicit()
    {
        return static::$implicit;
    }

    public static function isAvailable()
    {
        return true;
    }

    public function rules()
    {
        return [];
    }

    public function validate()
    {
        return $this->traitValidate($this->request, $this->rules());
    }

    public static function setView($view)
    {
        static::$view = $view;
    }

    public static function getView()
    {
        return static::$view;
    }

    public function getSkin()
    {
        return static::resolveSkin($this->getSkinKey());
    }

    public function getSkinKey()
    {
        return $this->skinKey;
    }

    public function setSkinKey($key)
    {
        $this->skinKey = $key;
    }

    public static function resolveSkin($key)
    {
        return static::$resolver->getAssignedSkinEntity($key);
    }

    public static function setSkinResolver($resolver)
    {
        static::$resolver = $resolver;
    }

    public static function getSkinResolver()
    {
        return static::$resolver;
    }

    public function service($abstract)
    {
        return static::$container->make($abstract);
    }

    public static function setContainer(Container $container)
    {
        static::$container = $container;
    }

    protected function data()
    {
        return [];
    }
}
