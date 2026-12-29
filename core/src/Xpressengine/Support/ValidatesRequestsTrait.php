<?php

/**
 * Trait ValidatesRequestsTrait
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support;

use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;

/**
 * Trait ValidatesRequestsTrait
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ValidatesRequestsTrait
{
    use ValidatesRequests{
        ValidatesRequests::validate as originValidate;
    }

    /**
     * The namespace for validation
     *
     * @var string
     */
    protected $validateTranslationNamespace = 'xe';

    /**
     * Validate the given request with the given rules.
     *
     * @param array $rules validation rules
     * @param array $customAttributes custom attributes
     *
     * @return array
     */
    public function validate(
        Request $request,
        array $rules,
        array $messages = [],
        array $customAttributes = [],
    ) {
        $transAttributes = [];

        foreach ($rules as $key => $val) {
            $transAttributes[$key] = xe_trans($this->validateTranslationNamespace.'::'.camel_case($key));
        }

        return $this->originValidate(
            $request,
            $rules,
            $messages,
            array_merge($transAttributes, $customAttributes),
        );
    }

    /**
     * Set the namespace for translation
     *
     * @param string $namespace namespace
     *
     * @return void
     */
    public function setValidateTranslationNamespace($namespace)
    {
        $this->validateTranslationNamespace = $namespace;
    }
}
