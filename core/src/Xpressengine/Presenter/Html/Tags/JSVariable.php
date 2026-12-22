<?php

/**
 * @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 */

namespace Xpressengine\Presenter\Html\Tags;

use Illuminate\Support\Arr;
use Illuminate\Support\Js;

class JSVariable
{
    use LocatableTrait;
    use HasHtmlComment;

    protected static $variables = [];

    public function __construct(private string $key, private mixed $value)
    {
    }

    public static function init($variables = [])
    {
        static::$variables = $variables;
    }

    public static function output($location = 'body.append')
    {
        $output = '';
        foreach (Arr::get(static::$variables, $location, []) as $variable) {
            if ($variable->hasHtmlComment) {
                $output .= $variable->buildComment('js-variable: '.$variable->key).PHP_EOL;
            }
            $output .= $variable->render().PHP_EOL;
        }

        return $output;
    }

    public function load()
    {
        foreach ($this->getLocations() as $location) {
            [$element, $position] = explode('.', $location);
            static::$variables[$element][$position][$this->key] = $this;
        }

        return $this;
    }

    public function render()
    {
        return '<script>window['.Js::from($this->key).'] = '.Js::from($this->value).';</script>';
    }

}
