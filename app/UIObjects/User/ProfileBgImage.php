<?php

/**
 * Class ProfileBgImage
 *
 * @category    UIObjects
 * @package     App\UIObjects\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\User;

/**
 * Class ProfileBgImage
 *
 * 사용자 프로필 배경 이미지 업로드 UIObject를 렌더링한다.
 *
 * - 프로필 배경 이미지 UIObject로 view와 id를 바인딩한다.
 * - 업로드 자산 정책은 ProfileImage를 재사용해 중복 설정을 회피한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ProfileBgImage extends ProfileImage
{
    /**
     * UIObject 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@profileBgImage';

    /**
     * 뷰 식별자.
     */
    protected string $view = 'uiobjects.user.profileBgImage';
}
