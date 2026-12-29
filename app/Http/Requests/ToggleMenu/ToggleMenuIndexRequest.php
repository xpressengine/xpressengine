<?php

/**
 * Class ToggleMenuIndexRequest
 *
 * @category    Http
 * @package     App\Http\Requests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\ToggleMenu;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class ToggleMenuIndexRequest
 *
 * 토글 메뉴 조회 요청에서 필요한 문맥 값을 읽기 전용 형태로 정규화한다.
 *
 * - 컨트롤러가 query string 해석 책임을 직접 들지 않도록 대상 타입/인스턴스/식별자를 정규화한다.
 * - 조회 요청은 필수 검증보다 타입 안정적인 읽기 API 제공에 초점을 둔다.
 *
 * @category    Http
 * @package     App\Http\Requests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ToggleMenuIndexRequest extends FormRequest
{
    /**
     * 권한 검증은 기존 라우트/미들웨어 경계에서 수행한다.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 토글 메뉴 대상 타입을 문자열로 정규화한다.
     *
     * 값이 없거나 문자열이 아니면 빈 문자열을 반환해 호출부가 별도 형 변환 없이 사용할 수 있게 한다.
     */
    public function targetType(): string
    {
        $targetType = $this->query('type');

        return is_string($targetType) ? $targetType : '';
    }

    /**
     * 토글 메뉴 인스턴스 범위를 문자열 또는 null로 반환한다.
     *
     * 인스턴스 스코프가 없는 조회 요청은 `null`을 반환해 전역 토글 메뉴 해석으로 위임한다.
     */
    public function instanceId(): ?string
    {
        $instanceId = $this->query('instanceId');

        return is_string($instanceId) ? $instanceId : null;
    }

    /**
     * 현재 토글 메뉴 대상 식별자를 문자열 또는 null로 반환한다.
     *
     * 토글 메뉴 조회 라우트는 query string 기반으로 동작하므로 식별자는 문자열 입력만 신뢰한다.
     */
    public function identifier(): ?string
    {
        $identifier = $this->query('id');

        return is_string($identifier) ? $identifier : null;
    }
}
