<?php

/**
 * Class LangController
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
use App\Facades\XeLang;
use App\Facades\XePlugin;
use App\Facades\XePresenter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Presenter\Presentable;

/**
 * Class LangController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LangController extends Controller
{
    /**
     * Show a list of languages.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function index(Request $request)
    {
        $namespace = $request->query('namespace');
        $keyword = $request->query('keyword');

        XeFrontend::translation([
            'xe::saved', 'xe::failed',
        ]);

        $conditions = [];

        if ($namespace) {
            $conditions['namespace'] = $namespace;
        }

        if ($keyword) {
            $conditions['keyword'] = $keyword;
        }

        $pagination = $this->search($conditions)
            ->groupBy('item')
            ->groupBy('namespace')
            ->paginate(10);

        $searchList = $pagination->toArray()['data'];
        $this->withLines($searchList);

        $namespaces = $this->search()->groupBy('namespace')->get()->toArray();
        $namespaces = array_pluck($namespaces, 'namespace');

        return XePresenter::make('lang.index', [
            'selected_namespace' => $namespace,
            'selected_keyword' => $keyword,
            'namespaces' => $namespaces,
            'searchList' => $searchList,
            'pagination' => $pagination->appends($request->except([
                $pagination->getPageName(),
            ])),
        ]);
    }

    /**
     * Search languages by a given keyword.
     *
     * @param Request $request request
     * @param string $locale locale
     * @return Presentable
     */
    public function searchKeyword(Request $request, $locale)
    {
        $term = $request->input('term');

        $searchList = $this->search([
            'locale' => $locale,
            'value' => $term,
        ])->get()->toArray();

        $this->withLines($searchList);

        return XePresenter::makeApi($searchList);
    }

    /**
     * Get language by a given key.
     *
     * @param string $key key
     * @return Presentable
     */
    public function getLinesWithKey($key)
    {
        list($namespace, $item) = XeLang::parseKey($key);

        $lines = $this->search([
            'namespace' => $namespace,
            'item' => $item,
        ])->get()->toArray();

        return XePresenter::makeApi($lines);
    }

    /**
     * Get languages by given keys.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function getLinesMany(Request $request)
    {
        $keys = $request->input('keys');

        if (is_array($keys) === false) {
            $keys = [$request->input('keys')];
        }

        $fetch = [];

        foreach ($keys as $key) {
            list($namespace, $item) = XeLang::parseKey($key);
            $fetch[$key] = $this->search([
                'namespace' => $namespace,
                'item' => $item,
            ])->get()->toArray();
        }

        return XePresenter::makeApi($fetch);
    }

    /**
     * 다국어 편집 에디터에서 저장시 실행
     * 미들웨어 수준에서 미리 저장되기 때문에 별다른 작업 없음
     *
     * @return Presentable
     */
    public function save()
    {
        return XePresenter::makeApi([]);
    }

    /**
     * Show plugins for imports target.
     *
     * @return Presentable
     */
    public function getImport()
    {
        return api_render('lang.import', [
            'plugins' => XePlugin::getAllPlugins(),
        ]);
    }

    /**
     * Import languages.
     *
     * @param Request $request request
     * @return RedirectResponse
     * @throws AuthorizationException
     */
    public function import(Request $request)
    {
        if (! $request->user()->isAdmin()) {
            throw new AuthorizationException(
                xe_trans('xe::accessDenied'),
            );
        }

        $this->validate($request, [
            'name' => 'required',
        ]);

        $parameters = [
            'name' => $request->input('name'),
            '--no-interaction' => true,
        ];

        if ($request->input('force')) {
            $parameters['--force'] = true;
        }

        if ($path = $request->input('path')) {
            $parameters['--path'] = $path;
        }

        if (Artisan::call('translation:import', $parameters) !== 0) {
            abort(403, 'Invalid path.');
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::processed'),
        ]);
    }

    /**
     * Make a query by given conditions.
     *
     * @param array $conditions conditions
     * @return DynamicQuery
     */
    private function search($conditions = [])
    {
        $query = XeDB::table('translation');
        $query->orderBy('namespace', 'asc');
        $query->orderBy('item', 'asc');
        $query->orderBy('id', 'desc');

        $query->when(Arr::get($conditions, 'namespace'), function ($query, $namespace) {
            $query->where('namespace', $namespace);
        });

        $query->when(Arr::get($conditions, 'keyword'), function ($query, $keyword) {
            $query->where(function ($query) use ($keyword) {
                return $query->where('item', $keyword)
                    ->orWhere('value', 'LIKE', '%'.$keyword.'%');
            });
        });

        $query->when(Arr::get($conditions, 'item'), function ($query, $item) {
            $query->where('item', $item);
        });

        $query->when(Arr::get($conditions, 'locale'), function ($query, $locale) {
            $query->where('locale', $locale);
        });

        $query->when(Arr::get($conditions, 'value'), function ($query, $value) {
            $query->where('value', 'LIKE', '%'.$value.'%');
        });

        return $query;
    }

    /**
     * Search line for a searched list.
     *
     * @param array $searchList search list
     * @return void
     */
    private function withLines($searchList)
    {
        foreach ($searchList as $search) {
            $namespace = $search->namespace;
            $item = $search->item;

            $search->lines = $this->search(
                [
                    'namespace' => $namespace,
                    'item' => $item,
                ],
            )->get()->toArray();
        }
    }
}
