<?php

/**
 * Class TermsHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User;

use Xpressengine\User\Models\Term;
use Xpressengine\User\Repositories\TermsRepository;

/**
 * Class TermsHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin TermsRepository
 */
class TermsHandler
{
    /**
     * Repository instance
     *
     * @var TermsRepository
     */
    protected $repo;

    /**
     * TermsHandler constructor.
     *
     * @param TermsRepository $repo repository instance
     */
    public function __construct(TermsRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Dynamically call the repository instance
     *
     * @param string $name method name
     * @param array $arguments arguments
     *
     * @return mixed
     */
    public function __call($name, $arguments)
    {
        return call_user_func_array([
            $this->repo,
            $name,
        ], $arguments);
    }

    /**
     * Set item to enable
     *
     * @param Term|Term[] $terms terms
     * @param int $order order number
     *
     * @return void
     */
    public function enable($terms, $order = 0)
    {
        if (is_iterable($terms)) {
            foreach ($terms as $termOrder => $term) {
                $this->repo->update($term, [
                    'is_enabled' => true,
                    'order' => $termOrder,
                ]);
            }
        } else {
            $this->repo->update($terms, [
                'is_enabled' => true,
                'order' => $order,
            ]);
        }
    }

    /**
     * Set item to disable
     *
     * @param Term|Term[] $terms terms
     *
     * @return void
     */
    public function disable($terms)
    {
        $terms = is_iterable($terms) ? $terms : [$terms];

        foreach ($terms as $termOrder => $term) {
            $this->repo->update($term, [
                'is_enabled' => false,
                'order' => $termOrder,
            ]);
        }
    }

    /**
     * 목록에서 정한 순서대로 약관 순서와 사용 여부를 저장한다.
     *
     * @param iterable $terms 정렬된 약관 목록
     * @param array $enabledIds 사용할 약관 id 목록
     *
     * @return void
     */
    public function arrange(iterable $terms, array $enabledIds)
    {
        $order = 0;

        foreach ($terms as $term) {
            $this->repo->update($term, [
                'is_enabled' => in_array($term->id, $enabledIds, true),
                'order' => $order++,
            ]);
        }
    }
}
