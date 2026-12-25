<?php

/**
 * This file is search engine optimizer setting.
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo;

if (! class_exists(__NAMESPACE__.'\Setting', false)) {
    /**
     * 레거시 `Xpressengine\Seo\Setting` 타입 참조를 새 구현으로 연결하는 하위 호환 alias다.
     *
     * [Compatibility Note]
     * - 기존 애플리케이션 코드나 플러그인이 `Setting` FQCN을 직접 type-hint 하더라도
     *   즉시 깨지지 않도록 `SeoSetting`으로 연결한다.
     * - 신규 코드는 이 alias를 통하지 말고 `SeoSetting`을 직접 사용해야 한다.
     *
     * @deprecated Use \Xpressengine\Seo\SeoSetting directly.
     * @see SeoSetting
     */
    class_alias(SeoSetting::class, __NAMESPACE__.'\Setting');
}
