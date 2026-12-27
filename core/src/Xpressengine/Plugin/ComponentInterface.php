<?php

/**
 * Interface ComponentInterface
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin;

/**
 * Interface ComponentInterface
 *
 * 플러그인에서 등록할 수 있는 XpressEngine의 구성요소(Component)들이 구현해야 하는 인터페이스
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface ComponentInterface
{
    /**
     * get component's id
     *
     * @return string|null
     */
    public static function getId();

    /**
     * set component's id
     *
     * @param string $id component id
     *
     * @return void
     */
    public static function setId($id);

    /**
     * set component's information
     *
     * @param string|array $key 추가하거나 수정할 information의 key 또는 정보 배열
     * @param mixed $value 추가하거나 수정할 information의 value
     *
     * @return void
     */
    public static function setComponentInfo($key, $value = null);

    /**
     * get component's information
     *
     * @param string $key 검색할 information의 키
     *
     * @return mixed
     */
    public static function getComponentInfo($key = null);

    /**
     * 컴포넌트 로더가 호출하는 정적 초기화 훅.
     *
     * 플러그인에서 재정의한 초기화 동작을 지원하는 공개 계약이다.
     *
     * @return void
     */
    public static function boot();

    /**
     * return settings settings uri
     *
     * @return null|string
     */
    public static function getSettingsURI();
}
