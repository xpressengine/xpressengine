<?php

/**
 * Class LangController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeDB;
use App\Facades\XeFrontend;
use App\Facades\XeLang;
use App\Facades\XePlugin;
use App\Facades\XePresenter;
use App\Http\Requests\Lang\ImportLanguageRequest;
use App\Http\Requests\Lang\LanguageIndexRequest;
use App\Http\Requests\Lang\LanguageKeysRequest;
use App\Http\Requests\Lang\LanguageKeywordRequest;
use Illuminate\Http\RedirectResponse;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LangController extends Controller
{
    /**
     * Show a list of languages.
     *
     * @return Presentable
     */
    public function index(LanguageIndexRequest $request)
    {
        XeFrontend::translation([
            'xe::saved', 'xe::failed',
        ]);

        $pagination = $this->search($request->validated())
            ->groupBy('item')
            ->groupBy('namespace')
            ->paginate(10);

        $searchList = $pagination->toArray()['data'];
        $this->withLines($searchList);

        $namespaces = $this->search()->groupBy('namespace')->get()->toArray();
        $namespaces = array_pluck($namespaces, 'namespace');

        return XePresenter::make('lang.index', [
            'selected_namespace' => $request->translationNamespace(),
            'selected_keyword' => $request->keyword(),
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
     * @param string $locale locale
     *
     * @return Presentable
     */
    public function searchKeyword(LanguageKeywordRequest $request, $locale)
    {
        $searchList = $this->search([
            'locale' => $locale,
            'value' => $request->term(),
        ])->get()->toArray();

        $this->withLines($searchList);

        return XePresenter::makeApi($searchList);
    }

    /**
     * Get language by a given key.
     *
     * @param string $key key
     *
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
     * @return Presentable
     */
    public function getLinesMany(LanguageKeysRequest $request)
    {
        $fetch = [];

        foreach ($request->translationKeys() as $key) {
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
     * @return RedirectResponse
     */
    public function import(ImportLanguageRequest $request)
    {
        $name = $request->sourceName();

        if ($name !== 'xe' && ! XePlugin::getPlugin($name)) {
            abort(403, 'Invalid path.');
        }

        $parameters = [
            'name' => $name,
            '--no-interaction' => true,
        ];

        if ($request->shouldForce()) {
            $parameters['--force'] = true;
        }

        if ($path = $request->sourcePath()) {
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
     *
     * @return DynamicQuery
     */
    private function search($conditions = [])
    {
        $query = XeDB::table('translation');
        $query->orderBy('namespace', 'asc');
        $query->orderBy('item', 'asc');
        $query->orderBy('id', 'desc');

        $query->when(
            Arr::get($conditions, 'namespace'),
            function ($query, $namespace) {
                $query->where('namespace', $namespace);
            },
        );

        $query->when(
            Arr::get($conditions, 'keyword'),
            function ($query, $keyword) {
                $query->where(function ($query) use ($keyword) {
                    return $query->where('item', $keyword)
                        ->orWhere('value', 'LIKE', '%'.$keyword.'%');
                });
            },
        );

        $query->when(
            Arr::get($conditions, 'item'),
            function ($query, $item) {
                $query->where('item', $item);
            },
        );

        $query->when(
            Arr::get($conditions, 'locale'),
            function ($query, $locale) {
                $query->where('locale', $locale);
            },
        );

        $query->when(
            Arr::get($conditions, 'value'),
            function ($query, $value) {
                $query->where('value', 'LIKE', '%'.$value.'%');
            },
        );

        return $query;
    }

    /**
     * 조회 결과의 각 번역 항목에 언어별 문구를 붙인다.
     *
     * @param array $searchList search list
     *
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
