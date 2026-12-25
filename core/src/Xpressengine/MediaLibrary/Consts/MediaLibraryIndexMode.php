<?php

/**
 * Class MediaLibraryIndexMode
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Consts;

/**
 * Class MediaLibraryIndexMode
 *
 * 미디어 라이브러리 목록 조회 모드를 정의한다.
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryIndexMode
{
    /**
     * 관리자 탐색 모드에서는 전체 폴더/파일 범위를 기준으로 조회를 허용한다.
     */
    public const int ADMIN = 1;

    /**
     * 일반 사용자 탐색 모드에서는 현재 사용자 소유 파일 범위로 조회를 제한한다.
     */
    public const int USER = 2;

    /**
     * 상수 전용 클래스이므로 인스턴스화하지 않는다.
     */
    private function __construct()
    {
    }

    /**
     * 전달된 조회 모드가 관리자 탐색 모드인지 판별한다.
     */
    public static function isAdmin(int $indexMode): bool
    {
        return $indexMode === self::ADMIN;
    }
}
