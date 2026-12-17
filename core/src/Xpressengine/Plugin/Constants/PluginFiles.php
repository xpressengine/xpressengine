<?php

/**
 * PluginFiles class.
 *
 * PHP version 7
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin\Constants
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Plugin\Constants;

/**
 * PluginFiles class.
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin\Constants
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class PluginFiles
{
    /**
     * 플러그인 엔트리 파일명이다.
     */
    public const ENTRY_FILE = 'plugin.php';

    /**
     * 플러그인 메타 파일명이다.
     */
    public const COMPOSER_FILE = 'composer.json';

    /**
     * 플러그인 루트에서 필수로 확인할 파일 목록이다.
     *
     * 순서는 사람이 읽는 점검 흐름과 오류 메시지 우선순서를 따른다.
     *
     * @var array<int, string>
     */
    public const REQUIRED_FILES = [
        self::ENTRY_FILE,
        self::COMPOSER_FILE,
    ];

    /**
     * 상수 전용 유틸리티 클래스이므로 인스턴스 생성을 막는다.
     *
     * 이 클래스는 상태를 갖지 않고 정적 규칙값만 제공하므로
     * `new`로 생성할 필요가 없다.
     */
    private function __construct()
    {
    }
}
