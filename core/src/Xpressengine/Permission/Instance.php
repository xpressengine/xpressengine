<?php

/**
 * Class Instance
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission;

use App\Facades\XeSite;

/**
 * Class Instance
 *
 * 권한 검사에서 사용할 인스턴스 단위 식별 정보를 불변 객체로 보관한다.
 *
 * [책임]
 * - 권한 이름과 사이트 키를 함께 저장해 동일성 기준을 단일화한다.
 * - 사이트 키 미지정 시 현재 사이트 문맥을 자동으로 바인딩해 호출부 보일러플레이트를 줄인다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class Instance
{
    private string $siteKey;

    /**
     * 사이트 문맥이 비어 있으면 현재 사이트 키로 정규화해 인스턴스를 구성한다.
     *
     * @param string $name 권한 항목 식별자(예: permission key).
     * @param string|null $siteKey 선택적 사이트 키.
     */
    public function __construct(private string $name, ?string $siteKey = null)
    {
        $this->siteKey = $this->resolveSiteKey($siteKey);
    }

    /**
     * 권한 이름을 반환한다.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 바인딩된 사이트 키를 반환한다.
     */
    public function getSiteKey(): string
    {
        return $this->siteKey;
    }

    /**
     * 사이트 키 미지정 시점의 기본 바인딩 규칙을 중앙집중화한다.
     */
    private function resolveSiteKey(?string $siteKey): string
    {
        if (blank($siteKey)) {
            return XeSite::getCurrentSiteKey();
        }

        return $siteKey;
    }
}
