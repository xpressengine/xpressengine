<?php

/**
 * Class SpotlightIndexRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Spotlight 목록 조회 쿼리 파라미터를 정규화한다.
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class SpotlightIndexRequest extends FormRequest
{
    /**
     * 권한 검증은 컨트롤러 미들웨어에서 수행한다.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Spotlight 키워드 필터를 문자열 또는 null로 반환한다.
     */
    public function keyword(): ?string
    {
        $keyword = $this->query('keyword');

        return is_string($keyword) ? $keyword : null;
    }

    /**
     * Spotlight 링크 필터를 문자열 또는 null로 반환한다.
     */
    public function link(): ?string
    {
        $link = $this->query('link');

        return is_string($link) ? $link : null;
    }
}
