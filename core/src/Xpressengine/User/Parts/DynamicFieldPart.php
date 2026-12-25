<?php

/**
 * Class DynamicFieldPart
 *
 * @category    User
 * @package     Xpressengine\User\Parts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Parts;

use Illuminate\Support\Collection;
use Xpressengine\Config\ConfigManager;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\DynamicFieldHandler;

/**
 * Class DynamicFieldPart
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DynamicFieldPart extends RegisterFormPart
{
    public const string ID = 'dynamic-fields';

    public const string NAME = 'xe::customItems';

    public const string DESCRIPTION = 'xe::descCustomItems';

    /**
     * Indicates if the form part is implicit
     *
     * @var bool
     */
    protected static $implicit = true;

    /**
     * The view for the form part
     *
     * @var string
     */
    protected static $view = 'register.forms.dfields';

    /**
     * Get validation rules of the form part
     *
     * @return array
     */
    public function rules()
    {
        $rules = Collection::make($this->getFields())->filter(function ($field) {
            return $field->isEnabled();
        })->map(function ($field) {
            return $field->getRules();
        })->collapse()->all();

        return $rules;
    }

    /**
     * Get data for form part view
     *
     * @return array
     */
    protected function data()
    {
        $useDynamicFields = app(ConfigManager::class)->getVal('user.register.dynamic_fields') ?? [];

        $fields = Collection::make($this->getFields())->filter(function ($field) {
            return $field->isEnabled();
        })->sortBy(function ($field) use ($useDynamicFields) {
            return array_search($field->getConfig()->get('id'), $useDynamicFields);
        });

        return ['fields' => $fields];
    }

    /**
     * Get dynamic field of the form part
     *
     * @return AbstractType[]
     */
    protected function getFields()
    {
        return $this->getDF()->gets('user');
    }

    /**
     * Get dynamic field service
     *
     * @return DynamicFieldHandler
     */
    protected function getDF()
    {
        return $this->service(DynamicFieldHandler::class);
    }
}
