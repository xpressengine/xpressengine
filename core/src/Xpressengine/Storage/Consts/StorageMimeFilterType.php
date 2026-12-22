<?php

/**
 * Class StorageMimeFilterType
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Consts;

/**
 * Storage 업로드 MIME filter 설정값을 정의한다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class StorageMimeFilterType
{
    /**
     * MIME filter 검사를 수행하지 않는 설정값이다.
     */
    public const string NONE = 'none';

    /**
     * 허용 목록 기반 MIME filter 설정값이다.
     */
    public const string ALLOWLIST = 'white';

    /**
     * 지정 목록 기반 MIME consistency check 설정값이다.
     */
    public const string LISTED_CHECK = 'black';

    /**
     * @deprecated 기존 설정값 이름과의 호환을 위한 별칭이다. 새 코드에서는 ALLOWLIST를 사용한다.
     */
    public const string WHITE = self::ALLOWLIST;

    /**
     * @deprecated 기존 설정값 이름과의 호환을 위한 별칭이다. 새 코드에서는 LISTED_CHECK를 사용한다.
     */
    public const string BLACK = self::LISTED_CHECK;

    /**
     * 상수 전용 클래스이므로 인스턴스화를 막는다.
     */
    private function __construct()
    {
    }
}
