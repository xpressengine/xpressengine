<?php

/**
 * This file defines SkinSection.php.
 *
 * @category    Sections
 * @package     App\Http\Sections
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Sections;

use Xpressengine\Skin\HttpSections\SkinSection as BaseSkinSection;

if (! class_exists(__NAMESPACE__.'\\SkinSection', false)) {
    /**
     * 레거시 `App\Http\Sections\SkinSection` 타입 참조를 코어 구현으로 연결하는 호환 alias다.
     *
     * @deprecated Use \Xpressengine\Skin\HttpSections\SkinSection directly.
     * @see BaseSkinSection
     */
    class_alias(BaseSkinSection::class, __NAMESPACE__.'\\SkinSection');
}
