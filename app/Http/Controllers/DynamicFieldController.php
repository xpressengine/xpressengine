<?php

/**
 * Class DynamicFieldController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeDB;
use App\Facades\XeFrontend;
use App\Facades\XePresenter;
use App\Http\Sections\DynamicFieldSection;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Translation\Translator;

/**
 * Class DynamicFieldController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DynamicFieldController extends Controller
{
    /**
     * Show list of dynamic field.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function index(Request $request)
    {
        /**
         * @var DynamicFieldHandler $dynamicField
         */
        $dynamicField = app(DynamicFieldHandler::class);

        $fields = [];
        $configs = $dynamicField->getConfigHandler()->gets($request->query('group'));

        /**
         * @var ConfigEntity $config
         */
        foreach ($configs as $config) {
            $fieldDetails = $config->getPureAll();
            $fieldType = $dynamicField->get($config->get('group'), $config->get('id'));
            $fieldDetails['typeName'] = $fieldType->name();
            $fieldDetails['skinName'] = $fieldType->getSkin()->name();
            $fieldDetails['label'] = xe_trans($fieldDetails['label']);

            $fields[] = $fieldDetails;
        }

        return XePresenter::makeApi([
            'list' => $fields,
        ]);
    }

    /**
     * Get skin options.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function getSkinOption(Request $request)
    {
        /**
         * @var DynamicFieldHandler $dynamicField
         */
        $dynamicField = app(DynamicFieldHandler::class);

        /**
         * @var ConfigHandler $configHandler
         */
        $configHandler = $dynamicField->getConfigHandler();
        $skinId = '';

        if (
            $request->query('id') != null
            && $config = $configHandler->get($request->query('group'), $request->query('id'))
        ) {
            $skinId = $config->get('skinId');
        }

        /**
         * @var RegisterHandler $registerHandler
         */
        $registerHandler = $dynamicField->getRegisterHandler();

        // fieldType 에 따른 Skin 리스트
        $skins = [];

        foreach ($registerHandler->getSkinsByType($dynamicField, $request->query('typeId')) as $skin) {
            $skins[$skin->getId()] = $skin->name();
        }

        return XePresenter::makeApi([
            'skins' => $skins,
            'skinId' => $skinId,
        ]);
    }

    /**
     * Get additional configure.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function getAdditionalConfigure(Request $request)
    {
        /**
         * @var DynamicFieldHandler $dynamicField
         */
        $dynamicField = app(DynamicFieldHandler::class);

        $configHandler = $dynamicField->getConfigHandler();

        $config = $configHandler->get($request->query('group'), $request->query('id'));

        $registerHandler = $dynamicField->getRegisterHandler();

        $fieldType = $registerHandler->getType($dynamicField, $request->query('typeId'));
        $fieldSkin = $registerHandler->getSkin($dynamicField, $request->query('skinId'));

        $rules = array_merge($fieldType->getSettingsRules(), $fieldSkin->getSettingsRules());

        XeFrontend::rule('dynamicFieldSection', $rules);

        return XePresenter::makeApi([
            'result' => $fieldType->getSettingsView($config).$fieldSkin->settings($config),
        ]);
    }

    /**
     * Store dynamic field
     *
     * @param Request $request request
     * @param Translator $translator Translator instance
     * @return Presentable
     */
    public function store(Request $request, Translator $translator)
    {
        /**
         * @var DynamicFieldHandler $dynamicField
         */
        $dynamicField = app(DynamicFieldHandler::class);

        $inputs = $request->all();
        unset($inputs['databaseName']);

        /**
         * @var RegisterHandler $registerHandler
         */
        $registerHandler = $dynamicField->getRegisterHandler();

        $fieldCreateRules = DynamicFieldSection::getCreateRules();
        $this->validate($request->instance(), $fieldCreateRules);

        $additionalRules = [];
        $fieldType = $registerHandler->getSkin($dynamicField, $inputs['typeId']);
        $fieldSkin = $registerHandler->getSkin($dynamicField, $inputs['skinId']);
        $additionalRules = array_merge(
            $additionalRules,
            $fieldType->getSettingsRules(),
            $fieldSkin->getSettingsRules(),
        );
        $this->validate($request->instance(), $additionalRules);

        $configHandler = $dynamicField->getConfigHandler();

        $config = $configHandler->getDefault();

        foreach ($inputs as $name => $value) {
            $config->set($name, $value);
        }

        $dynamicField->setConnection(XeDB::connection($request->input('databaseName')));
        $dynamicField->create($config);

        $row = $config->getPureAll();

        $fieldType = $registerHandler->getType($dynamicField, $row['typeId']);
        $fieldSkin = $registerHandler->getSkin($dynamicField, $row['skinId']);
        $row['typeName'] = $fieldType->name();
        $row['skinName'] = $fieldSkin->name();

        $multiLang = $translator->getPreprocessorValues($inputs, session()->get('locale'));
        $row['label'] = $multiLang['label'];

        return XePresenter::makeApi($row);
    }

    /**
     * Update dynamic field.
     *
     * @param Request $request request
     * @param Translator $translator Translator instance
     * @return Presentable
     */
    public function update(Request $request, Translator $translator)
    {
        /**
         * @var DynamicFieldHandler $dynamicField
         */
        $dynamicField = app(DynamicFieldHandler::class);

        $inputs = $request->all();
        unset($inputs['databaseName']);

        /**
         * @var RegisterHandler $registerHandler
         */
        $registerHandler = $dynamicField->getRegisterHandler();

        $fieldUpdateRules = DynamicFieldSection::getUpdateRules();
        $this->validate($request->instance(), $fieldUpdateRules);

        $additionalRules = [];
        $fieldType = $registerHandler->getSkin($dynamicField, $inputs['typeId']);
        $fieldSkin = $registerHandler->getSkin($dynamicField, $inputs['skinId']);
        $additionalRules = array_merge(
            $additionalRules,
            $fieldType->getSettingsRules(),
            $fieldSkin->getSettingsRules(),
        );
        $this->validate($request->instance(), $additionalRules);

        $configHandler = $dynamicField->getConfigHandler();

        $config = $configHandler->get($inputs['group'], $inputs['id']);

        foreach ($inputs as $name => $value) {
            $config->set($name, $value);
        }

        $dynamicField->setConnection(XeDB::connection($request->input('databaseName')));
        $dynamicField->put($config);

        $row = $config->getPureAll();
        $fieldType = $registerHandler->getType($dynamicField, $row['typeId']);
        $fieldSkin = $registerHandler->getSkin($dynamicField, $row['skinId']);
        $row['typeName'] = $fieldType->name();
        $row['skinName'] = $fieldSkin->name();

        if (isset($inputs['label']) === true) {
            $multiLang = $translator->getPreprocessorValues($inputs, session()->get('locale'));
            $row['label'] = $multiLang['label'];
        } else {
            $row['label'] = xe_trans($row['label']);
        }

        return XePresenter::makeApi($row);
    }

    /**
     * Get edit information
     *
     * @param Request $request request
     * @return Presentable
     */
    public function getEditInfo(Request $request)
    {
        /**
         * @var DynamicFieldHandler $dynamicField
         */
        $dynamicField = app(DynamicFieldHandler::class);

        /**
         * @var ConfigHandler $configHandler
         */
        $configHandler = $dynamicField->getConfigHandler();
        $config = $configHandler->get($request->query('group'), $request->query('id'));

        return XePresenter::makeApi([
            'config' => $config->getPureAll(),
        ]);
    }

    /**
     * Destroy a field.
     *
     * @param Request $request request
     *
     * @throws HttpException
     *
     * @return Presentable
     */
    public function destroy(Request $request)
    {
        /**
         * @var DynamicFieldHandler $dynamicField
         */
        $dynamicField = app(DynamicFieldHandler::class);

        /**
         * @var ConfigHandler $configHandler
         */
        $configHandler = $dynamicField->getConfigHandler();

        $config = $configHandler->get($request->input('group'), $request->input('id'));

        if ($config->get('protect', false)) {
            throw new HttpException(400, xe_trans('xe::unableDeleteProtectedDynamicField', [
                'label' => xe_trans($config->get('label', $request->input('id'))),
            ]));
        }

        $dynamicField->setConnection(XeDB::connection($request->input('databaseName')));
        $dynamicField->drop($config);

        return XePresenter::makeApi([
            'id' => $request->input('id'),
        ]);
    }
}
