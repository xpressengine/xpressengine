<?php

/**
 * Class TermsController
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
use App\Facades\XeLang;
use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\Models\Term;
use Xpressengine\User\TermsHandler;

/**
 * Class TermsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TermsController extends Controller
{
    /**
     * @var TermsHandler
     */
    protected $handler;

    /**
     * TermsController constructor.
     *
     * @param TermsHandler $handler
     */
    public function __construct(TermsHandler $handler)
    {
        $this->handler = $handler;
    }

    /**
     * Show list for registered terms.
     *
     * @return Presentable
     */
    public function index()
    {
        $terms = $this->handler->all();

        return XePresenter::make('user.settings.setting.terms.index', compact('terms'));
    }

    /**
     * Show the term registration form.
     *
     * @return Presentable
     */
    public function create()
    {
        return XePresenter::make('user.settings.setting.terms.create', [
            'locales' => XeLang::getLocales(),
        ]);
    }

    /**
     * Create a term.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        $this->validate($request, ['title' => 'langRequired']);

        $last = $this->handler->lastOrder();
        $this->handler->create([
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'content' => $request->input('content'),
            'is_require' => $request->input('is_require') === 'require',
            'order' => $last === null ? 0 : $last + 1,
        ]);

        return redirect()->route('settings.user.setting.terms.index')->with('alert', [
            'type' => 'success', 'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Show edit form for the term
     *
     * @param string $id identifier
     * @return Presentable
     */
    public function edit($id)
    {
        $term = $this->handler->find($id);

        return XePresenter::make('user.settings.setting.terms.edit', [
            'term' => $term,
        ]);
    }

    /**
     * Update a term.
     *
     * @param Request $request request
     * @param string $id identifier
     * @return RedirectResponse
     */
    public function update(Request $request, $id)
    {
        if (! $term = $this->handler->find($id)) {
            throw new HttpException(422, "undefined [#{$id}]");
        }

        $this->validate($request, ['title' => 'langRequired']);

        $this->handler->update($term, [
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'content' => $request->input('content'),
            'is_require' => $request->input('is_require') === 'require',
        ]);

        return redirect()->route('settings.user.setting.terms.index')->with('alert', [
            'type' => 'success', 'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Destroy terms.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function destroies(Request $request)
    {
        XeDB::transaction(function () use ($request) {
            foreach ($request->input('id', []) as $id) {
                $this->handler->delete($this->handler->find($id));
            }
        });

        return redirect()->route('settings.user.setting.terms.index')->with('alert', [
            'type' => 'success', 'message' => xe_trans('xe::deleted'),
        ]);
    }

    /**
     * Set enables terms.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function enable(Request $request)
    {
        XeDB::transaction(function () use ($request) {
            $orders = array_flip(array_wrap($request->input('orders')));
            $enables = $request->input('enable') ?: [];

            /** @var Collection $terms */
            $terms = $this->handler->all()->sortBy(function (Term $term, int $key) use ($orders) {
                return array_get($orders, $term->id) ?? $key;
            });

            $this->handler->arrange($terms->values(), array_wrap($enables));
        });

        return redirect()->route('settings.user.setting.terms.index')->with('alert', [
            'type' => 'success', 'message' => xe_trans('xe::saved'),
        ]);
    }
}
