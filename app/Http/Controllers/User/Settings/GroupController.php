<?php

/**
 * Class GroupController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\User\Settings;

use function app;
use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Settings\DeleteGroupsRequest;
use App\Http\Requests\User\Settings\SearchGroupRequest;
use App\Http\Requests\User\Settings\StoreGroupRequest;
use App\Http\Requests\User\Settings\UpdateGroupRequest;
use App\Http\Requests\User\Settings\UpdateJoinGroupRequest;
use Exception;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use XeSite;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Exceptions\NotExistsException;
use Xpressengine\Presenter\Exceptions\InvalidPresenterException;
use Xpressengine\Presenter\Exceptions\NotFoundFormatException;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\Repositories\UserGroupRepository;

use Xpressengine\User\Repositories\UserGroupRepositoryInterface;

/**
 * Class GroupController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GroupController extends Controller
{
    /** @var UserGroupRepository */
    private readonly UserGroupRepositoryInterface $groups;

    public function __construct(
        UserGroupRepositoryInterface $groups,
        private readonly ConfigManager $configManager,
    ) {
        $this->groups = $groups;
    }

    /**
     * Show group list
     *
     * @return Presentable
     * @throws BindingResolutionException
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function index()
    {
        $groups = $this->groups->with('userCountRelation')->where(
            'site_key',
            XeSite::getCurrentSiteKey(),
        )->orderBy('created_at')->get();

        $config = $this->configManager->get('user.register');
        $joinGroup = $config->get('joinGroup');

        return XePresenter::make('user.settings.group.index', [
            'groups' => $groups,
            'joinGroup' => $joinGroup,
        ]);
    }

    /**
     * Show group creation page
     *
     * @return Presentable
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function create()
    {
        return XePresenter::make('user.settings.group.create');
    }

    /**
     * Store group
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function store(StoreGroupRequest $request)
    {
        $input = $request->validated();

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
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function edit($id)
    {
        $group = $this->groups->find($id);

        return XePresenter::make('user.settings.group.edit', ['group' => $group]);
    }

    /**
     * Update group information.
     *
     * @param string $id identifier
     * @return RedirectResponse
     * @throws Exception
     */
    public function update(UpdateGroupRequest $request, $id)
    {
        $input = $request->validated();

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
     * @return Presentable
     * @throws BindingResolutionException
     * @throws NotExistsException
     * @throws ValidationException
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function updateJoinGroup(UpdateJoinGroupRequest $request)
    {
        $groupId = $request->joinGroupId();

        $joinConfig = $this->configManager->get('user.register');

        $joinConfig->set('joinGroup', $groupId);
        $this->configManager->modify($joinConfig);

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans('xe::defaultGroupHasChanged'),
            'groupId' => $groupId,
        ]);
    }

    /**
     * Delete a group
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function destroy(DeleteGroupsRequest $request)
    {
        $groupIds = $request->groupIds();

        $joinConfig = $this->configManager->get('user.register');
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
     * @throws ValidationException
     * @throws InvalidPresenterException
     * @throws NotFoundFormatException
     */
    public function search(SearchGroupRequest $request, $keyword = null)
    {
        if ($keyword === null) {
            return XePresenter::makeApi([]);
        }

        $site_key = $request->siteKey() ?: XeSite::getCurrentSiteKey();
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
