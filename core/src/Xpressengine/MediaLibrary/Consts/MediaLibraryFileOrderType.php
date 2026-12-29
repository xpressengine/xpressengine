<?php

/**
 * Class MediaLibraryFileOrderType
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
 * Class MediaLibraryFileOrderType
 *
 * 미디어 라이브러리 파일 목록 정렬 모드를 정의한다.
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryFileOrderType
{
    /**
     * 최신 수정순 정렬 모드다.
     */
    public const int UPDATED_DESC = 1;

    /**
     * 생성일 내림차순 정렬 모드다.
     */
    public const int CREATED_DESC = 2;

    /**
     * 제목 오름차순 정렬 모드다.
     */
    public const int TITLE_ASC = 3;

    /**
     * 파일 크기 내림차순 정렬 모드다.
     */
    public const int FILE_SIZE_DESC = 4;

    /**
     * 사용자명 오름차순 정렬 모드다.
     */
    public const int USER_NAME_ASC = 5;

    /**
     * 상수 전용 클래스이므로 인스턴스화하지 않는다.
     */
    private function __construct()
    {
    }
}
