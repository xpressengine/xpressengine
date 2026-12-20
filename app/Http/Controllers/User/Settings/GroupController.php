<?php

/**
 * Class GroupController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\User\Settings;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\RedirectResponse;
use XeSite;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\Repositories\UserGroupRepository;
use Xpressengine\User\Repositories\UserGroupRepositoryInterface;

/**
 * Class GroupController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GroupController extends Controller
{
    /**
     * @var UserGroupRepository
     */
    protected $groups;

    /**
     * GroupController constructor.
     */
    public function __construct()
    {
        $this->groups = app(UserGroupRepositoryInterface::class);
    }

    /**
     * Show group list
     *
     * @return Presentable
     */
    public function index()
    {
        $groups = $this->groups->with('userCountRelation')->where(
            'site_key',
            XeSite::getCurrentSiteKey(),
        )->orderBy('created_at')->get();

        $config = app(ConfigManager::class)->get('user.register');
        $joinGroup = $config->get('joinGroup');

        return XePresenter::make('user.settings.group.index', compact('groups', 'joinGroup'));
    }

    /**
     * Show group creation page
     *
     * @return Presentable
     */
    public function create()
    {
        return XePresenter::make('user.settings.group.create');
    }

    /**
     * Store group
     *
     * @param Request $request request
     * @return RedirectResponse
     * @throws Exception
     */
    public function store(Request $request)
    {
        $input = $request->only([
            'name',
            'description',
        ]);

        $this->validate($request, [
            'name' => 'Required',
            'description' => 'Required',
        ]);

        XeDB::beginTransaction();

        try {
            $this->groups->create($input);
        } catch (Exception $e) {
            XeDB::rollBack();

            throw $e;
        }
        XeDB::commit();

        return redirect()->route('manage.group.index')->with('alert', [
            'type' => 'success', 'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Show group editing page
     *
     * @param string $id identifier
     * @return Presentable
     */
    public function edit($id)
    {
        $group = $this->groups->find($id);

        return XePresenter::make('user.settings.group.edit', compact('group'));
    }

    /**
     * Update group information.
     *
     * @param Request $request request
     * @param string $id identifier
     * @return RedirectResponse
     * @throws Exception
     */
    public function update(Request $request, $id)
    {
        $input = $request->only([
            'name',
            'description',
        ]);

        $this->validate($request, ['name' => 'required']);

        $group = $this->groups->find($id);

        XeDB::beginTransaction();

        try {
            $this->groups->update($group, $input);
        } catch (Exception $e) {
            XeDB::rollBack();

            throw $e;
        }
        XeDB::commit();

        return redirect()->route('manage.group.index')->with('alert', [
            'type' => 'success', 'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Set the group to be registered when the user registered.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function updateJoinGroup(Request $request)
    {
        $this->validate($request, ['join_group' => 'required']);

        $groupId = $request->input('join_group');

        $joinConfig = \app(ConfigManager::class)->get('user.register');

        $joinConfig->set('joinGroup', $groupId);
        \app(ConfigManager::class)->modify($joinConfig);

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans('xe::defaultGroupHasChanged'),
            'groupId' => $groupId,
        ]);
    }

    /**
     * Delete a group
     *
     * @param Request $request request
     * @return RedirectResponse
     * @throws Exception
     */
    public function destroy(Request $request)
    {
        $this->validate($request, ['id' => 'required|array']);
        $groupIds = $request->input('id');

        $joinConfig = \app(ConfigManager::class)->get('user.register');
        $joinGroup = $joinConfig->get('joinGroup');
        $groups = $this->groups->query()->whereIn('id', $groupIds)->get();

        XeDB::beginTransaction();

        try {
            foreach ($groups as $group) {
                if ($joinGroup !== $group->id) {
                    $this->groups->delete($group);
                }
            }
        } catch (Exception $e) {
            XeDB::rollBack();

            throw $e;
        }
        XeDB::commit();

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::deleted'),
        ]);
    }

    /**
     * Search group
     *
     * @param string|null $keyword keyword
     * @return Presentable
     */
    public function search($keyword = null)
    {
        if ($keyword === null) {
            return XePresenter::makeApi([]);
        }

        $site_key = request()->query('site_key') == null ? XeSite::getCurrentSiteKey() : request()->query('site_key');
        $matched = $this->groups->where(
            'name',
            'like',
            '%'.$keyword.'%',
        )->where(
            'site_key',
            $site_key,
        )->paginate()->items();

        return XePresenter::makeApi($matched);
    }
}
