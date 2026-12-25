<?php

/**
 * Class ToggleMenuSettingRequest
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
 * Class ToggleMenuSettingRequest
 *
 * 토글 메뉴 설정 저장 요청의 검증과 입력 정규화를 담당한다.
 *
 * - 설정 저장에 필요한 최소 입력을 검증한다.
 * - 컨트롤러가 `items`, `inherit`, `redirect`를 직접 파싱하지 않도록 정규화된 읽기 API를 제공한다.
 *
 * @category    Http
 * @package     App\Http\Requests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ToggleMenuSettingRequest extends FormRequest
{
    /**
     * 권한 검증은 기존 라우트/미들웨어 경계에서 수행한다.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 토글 메뉴 설정 저장에 필요한 최소 입력을 검증한다.
     *
     * `items`는 선택 입력이지만 전달될 경우 배열 구조를 강제해 활성화 키 정규화가 단순하게 유지되도록 한다.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => [
                'required',
                'string',
            ],
            'instanceId' => [
                'nullable',
                'string',
            ],
            'items' => [
                'sometimes',
                'array',
            ],
            'items.*' => [
                'string',
            ],
            'inherit' => [
                'sometimes',
            ],
            'redirect' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * 토글 메뉴 대상 타입을 문자열로 반환한다.
     *
     * validation 이후에도 호출부는 문자열 계약만 의존하도록 한 번 더 방어적으로 정규화한다.
     */
    public function targetType(): string
    {
        $targetType = $this->input('type');

        return is_string($targetType) ? $targetType : '';
    }

    /**
     * 토글 메뉴 인스턴스 범위를 문자열 또는 null로 반환한다.
     *
     * 인스턴스 스코프가 비어 있으면 `null`을 반환해 상위 로직이 전역 설정으로 해석하게 한다.
     */
    public function instanceId(): ?string
    {
        $instanceId = $this->input('instanceId');

        return is_string($instanceId) ? $instanceId : null;
    }

    /**
     * 활성화할 토글 메뉴 키 목록을 문자열 배열로 정규화한다.
     *
     * 검증 단계에서 배열 구조만 보장하고, 여기서는 개별 항목을 문자열 목록으로 압축해 핸들러 경계로 넘긴다.
     *
     * @return array<int, string>
     */
    public function activatedItemKeys(): array
    {
        $itemKeys = $this->input('items', []);

        if (! is_array($itemKeys)) {
            return [];
        }

        $resolvedItemKeys = [];

        foreach ($itemKeys as $itemKey) {
            if (is_string($itemKey) || is_int($itemKey)) {
                $resolvedItemKeys[] = (string) $itemKey;
            }
        }

        return $resolvedItemKeys;
    }

    /**
     * 상속 설정이 켜진 경우 true를 반환한다.
     *
     * HTML form의 다양한 truthy 표현을 Laravel의 boolean 해석 규칙으로 일관되게 흡수한다.
     */
    public function shouldInheritActivation(): bool
    {
        return $this->boolean('inherit');
    }

    /**
     * 저장 후 이동할 리다이렉트 URL을 문자열 또는 null로 반환한다.
     *
     * 리다이렉트 대상이 없으면 `null`을 반환해 컨트롤러가 기본 관리 화면으로 안전하게 fallback 하게 한다.
     */
    public function redirectTo(): ?string
    {
        $redirectTo = $this->input('redirect');

        return is_string($redirectTo) ? $redirectTo : null;
    }
}
