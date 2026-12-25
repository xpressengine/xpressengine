<?php

/**
 * Class RegisterSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRegisterSettingsRequest;
use App\Http\Sections\DynamicFieldSection;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use XePresenter;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Exceptions\NotExistsException;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;
use Xpressengine\Presenter\Exceptions\InvalidPresenterException;
use Xpressengine\Presenter\Exceptions\NotFoundFormatException;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserRegisterHandler;

/**
 * Class RegisterSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterSettingsController extends Controller
{
    /**
     * @return Presentable
     * @throws BindingResolutionException
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function editSetting(UserHandler $userHandler)
    {
        $config = app(ConfigManager::class)->get('user.register');

        $parts = $userHandler->getRegisterParts();
        $activated = array_keys(array_intersect_key(array_flip($config->get('forms', [])), $parts));

        list($activateParts, $deactivateParts) = collect($parts)->partition(function ($part, $key) use ($activated) {
            return in_array($key, $activated) || $part::isImplicit();
        });

        $parts = $activateParts->sortBy(function ($_part, $key) use ($activated) {
            return array_search($key, $activated);
        })->union($deactivateParts);

        $passwordRules = explode('|', $config->get('password_rules'));
        $passwordMinLength = 6;

        foreach ($passwordRules as $rule) {
            if (strpos($rule, 'min:') !== false) {
                [, $passwordMinLength] = explode(':', $rule, 2);

                break;
            }
        }

        $dynamicFieldSortKeys = $config->get('dynamic_fields', []);
        list($activateDynamicFields, $deActivateDynamicFields) = Collection::make(app(DynamicFieldHandler::class)->gets('user'))
            ->partition(function ($_field, $key) use ($dynamicFieldSortKeys) {
                return in_array($key, $dynamicFieldSortKeys);
            });
        $dynamicFields = $activateDynamicFields->sortBy(function ($field) use ($dynamicFieldSortKeys) {
            return array_search($field->getConfig()->get('id'), $dynamicFieldSortKeys);
        })->union($deActivateDynamicFields);

        /**
         * @var RegisterHandler $registerHandler
         */
        $dynamicFieldHandler = app(DynamicFieldHandler::class);
        $registerHandler = $dynamicFieldHandler->getRegisterHandler();
        $types = $registerHandler->getTypes($dynamicFieldHandler);
        $fieldTypes = [];

        foreach ($types as $type) {
            $fieldTypes[] = $type;
        }

        $connection = $userHandler->getConnection();
        $dynamicFieldSection = new DynamicFieldSection('user', $connection, false);

        return XePresenter::make(
            'settings.register',
            [
                'config' => $config,
                'parts' => $parts,
                'activated' => $activated,
                'passwordRules' => $passwordRules,
                'passwordMinLength' => $passwordMinLength,
                'dynamicFields' => $dynamicFields,
                'fieldTypes' => $fieldTypes,
                'dynamicFieldSection' => $dynamicFieldSection,
            ],
        );
    }

    /**
     * update register setting
     *
     * @return RedirectResponse
     * @throws BindingResolutionException
     * @throws NotExistsException
     * @throws ValidationException
     */
    public function updateSetting(UpdateRegisterSettingsRequest $request)
    {
        $inputs = $request->except('_token');
        $inputs['password_rules']['min'] = $request->minimumPasswordLength();
        app(UserRegisterHandler::class)->updateConfig($inputs);

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }
}
