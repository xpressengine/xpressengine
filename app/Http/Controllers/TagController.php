<?php

/**
 * Class TagController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Tag\TagHandler;

/**
 * 태그 자동완성 요청을 태그 핸들러와 presenter 경계로 조율한다.
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagController extends Controller
{
    public function __construct(private readonly TagHandler $tagHandler)
    {
    }

    /**
     * 요청 문자열 기준 자동완성 단어 목록을 API 응답으로 반환한다.
     */
    public function autoComplete(Request $request): Presentable
    {
        $this->validate($request, [
            'string' => 'nullable|string',
            'instance_id' => 'sometimes|nullable|string',
        ]);

        $query = (string) $request->query(key: 'string', default: '');
        $instanceId = $request->query('instance_id');
        $instanceId = $instanceId === '' ? null : $instanceId;

        // 공개 자동완성은 instance 범위가 명시된 경우에만 조회해 전역 태그 사전 열거를 막는다.
        if ($instanceId === null) {
            return XePresenter::makeApi();
        }

        $words = $this->tagHandler->similarWord(
            $query,
            instanceId: $instanceId,
        );

        return XePresenter::makeApi(
            $words,
        );
    }
}
