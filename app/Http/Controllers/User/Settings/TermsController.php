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
use App\Http\Requests\User\Settings\DeleteTermsRequest;
use App\Http\Requests\User\Settings\EnableTermsRequest;
use App\Http\Requests\User\Settings\SaveTermsRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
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

        return XePresenter::make('user.settings.setting.terms.index', ['terms' => $terms]);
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
     * @param SaveTermsRequest $request request
     * @return RedirectResponse
     */
    public function store(SaveTermsRequest $request)
    {
        $last = $this->handler->lastOrder();
        $this->handler->create([
            'title' => $request->validated('title'),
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
     * @param SaveTermsRequest $request request
     * @param string $id identifier
     * @return RedirectResponse
     */
    public function update(SaveTermsRequest $request, $id)
    {
        $this->handler->update($request->term(), [
            'title' => $request->validated('title'),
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
     * @param DeleteTermsRequest $request request
     * @return RedirectResponse
     */
    public function destroies(DeleteTermsRequest $request)
    {
        XeDB::transaction(function () use ($request) {
            foreach ($request->validated('id', []) as $id) {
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
     * @param EnableTermsRequest $request request
     * @return RedirectResponse
     */
    public function enable(EnableTermsRequest $request)
    {
        XeDB::transaction(function () use ($request) {
            $orders = array_flip($request->validated('orders'));
            $enables = $request->validated('enable');

            /** @var Collection $terms */
            $terms = $this->handler->all()->sortBy(function (Term $term, int $key) use ($orders) {
                return array_get($orders, $term->id) ?? $key;
            });

            $this->handler->arrange($terms->values(), $enables);
        });

        return redirect()->route('settings.user.setting.terms.index')->with('alert', [
            'type' => 'success', 'message' => xe_trans('xe::saved'),
        ]);
    }
}
