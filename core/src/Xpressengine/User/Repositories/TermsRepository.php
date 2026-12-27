<?php

/**
 * Class TermsRepository
 *
 * @category    User
 * @package     Xpressengine\User\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Repositories;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Collection;
use Xpressengine\Support\EloquentRepositoryTrait;
use Xpressengine\User\Models\Term;

/**
 * Class TermsRepository
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<Term>
 */
class TermsRepository
{
    /** @use EloquentRepositoryTrait<Term> */
    use EloquentRepositoryTrait;

    /**
     * Return all terms
     *
     * @return Collection<int, Term>
     */
    public function all()
    {
        return $this->query()->where(
            'site_key',
            XeSite::getCurrentSiteKey(),
        )->orderBy('order')->orderBy('id')->get();
    }

    /**
     * Return number of last order
     *
     * @return mixed
     */
    public function lastOrder()
    {
        return $this->query()->where('site_key', XeSite::getCurrentSiteKey())->max('order');
    }

    /**
     * Return number of last disabled order
     *
     * @return mixed
     */
    public function lastDisabledOrder()
    {
        return $this->query()->where(
            'site_key',
            XeSite::getCurrentSiteKey(),
        )->where(
            'is_enabled',
            false,
        )->max('order');
    }

    /**
     * Return enabled terms item
     *
     * @return Collection<int, Term>
     */
    public function fetchEnabled()
    {
        return $this->query()->where(
            'site_key',
            XeSite::getCurrentSiteKey(),
        )->where(
            'is_enabled',
            true,
        )->orderBy('order')->get();
    }

    /**
     * Return enabled, required terms.
     *
     * @return Collection<int, Term>
     */
    public function fetchRequireEnabled()
    {
        return $this->query()->where(
            'site_key',
            XeSite::getCurrentSiteKey(),
        )->where([
            [
                'is_enabled',
                true,
            ],
            [
                'is_require',
                true,
            ],
        ])->orderBy('order')->get();
    }

    /**
     * Create new item
     *
     * @param array $attributes attributes
     *
     * @return Term
     */
    public function create($attributes)
    {
        return $this->query()->create($attributes);
    }
}
