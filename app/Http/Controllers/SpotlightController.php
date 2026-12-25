<?php

/**
 * Class SpotlightController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SpotlightIndexRequest;
use App\Http\Requests\SpotlightRequest;
use Illuminate\Http\JsonResponse;
use Xpressengine\Spotlight\Services\SpotlightService;

/**
 * Class SpotlightController
 *
 * 관리자용 Spotlight 조회 API 엔드포인트를 제공한다.
 *
 * - 요청 파라미터를 읽어 SpotlightService 검색/단건 조회 유스케이스를 호출한다.
 * - 응답 포맷은 Laravel JSON 응답으로 고정한다.
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightController extends Controller
{
    public function __construct(private readonly SpotlightService $spotlightService)
    {
    }

    /**
     * 키워드/링크 필터 조건으로 Spotlight 목록을 조회한다.
     */
    public function index(SpotlightIndexRequest $request): JsonResponse
    {
        $spotlights = $this->spotlightService->search($request->keyword(), $request->link());

        $items = [];

        foreach ($spotlights as $spotlight) {
            $items[] = $spotlight->toArray();
        }

        return response()->json($items);
    }

    /**
     * 식별자로 Spotlight 항목 하나를 조회한다.
     */
    public function show(SpotlightRequest $_, string $id): JsonResponse
    {
        $spotlightEntity = $this->spotlightService->getOrFail($id);

        return response()->json($spotlightEntity->toArray());
    }
}
