<?php

/**
 * Class StorageMimeFilterType
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Consts;

/**
 * Class StorageMimeFilterType
 *
 * Storage 업로드 MIME filter 설정값을 정의한다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageMimeFilterType
{
    /**
     * 기본 차단 규칙과 사용자 차단 규칙만 적용한다.
     */
    public const string NONE = 'none';

    /**
     * 차단 검사 후 허용 목록에 일치하는 파일만 허용한다.
     */
    public const string ALLOWLIST = 'white';

    /**
     * 차단 검사 후 목록에 등록된 확장자의 MIME 유형을 확인한다.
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

    /** 모든 필터 모드에 적용하며 사용자 설정으로 해제할 수 없는 차단 규칙. */
    public const array DEFAULT_BLOCKED = [
        'swf' => [
            'application/x-shockwave-flash',
            'application/vnd.adobe.flash.movie',
            'application/futuresplash',
        ],
        'flv' => 'video/x-flv',
        'f4v' => 'video/x-f4v',
        'php*' => [
            'application/x-httpd-php*',
            'application/x-php',
            'text/x-php',
        ],
        'pht*' => 'application/x-httpd-php',
        'phar' => 'application/x-phar',
        'shtml' => 'text/x-server-parsed-html',
    ];

    private function __construct()
    {
    }
}
