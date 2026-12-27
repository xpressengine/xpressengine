<?php

/**
 * Class DefaultSkin
 *
 * @category    FieldSkins
 * @package     App\FieldSkins\Address
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\FieldSkins\Address;

use App\Facades\XeFrontend;
use Illuminate\View\View;
use Xpressengine\DynamicField\AbstractSkin;

/**
 * Class DefaultSkin
 *
 * @category    FieldSkins
 * @package     App\FieldSkins\Address
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DefaultSkin extends AbstractSkin
{
    protected static $id = 'fieldType/xpressengine@Address/fieldSkin/xpressengine@default';

    protected static $loaded = false;

    /**
     * get name of skin
     *
     * @return string
     */
    public function name()
    {
        return 'Address default skin';
    }

    /**
     * 다이나믹필스 생성할 때 스킨 설정에 적용될 rule 반환
     *
     * @return array
     */
    public function getSettingsRules()
    {
        return [];
    }

    /**
     * get view file directory path
     *
     * @return string
     */
    public function getPath()
    {
        return 'dynamicField/address/default';
    }

    /**
     * 등록 form 에 추가될 html 코드 반환
     * return html tag string
     *
     * @param array $args parameters
     *
     * @return View
     */
    public function create(array $args)
    {
        if (self::$loaded === false) {
            self::$loaded = true;
            $this->appendScript();
        }

        return parent::create($args);
    }

    /**
     * 수정 form 에 추가될 html 코드 반환
     * return html tag string
     *
     * @param array $args parameters
     *
     * @return View
     */
    public function edit(array $args)
    {
        if (self::$loaded === false) {
            self::$loaded = true;
            $this->appendScript();
        }

        return parent::edit($args);
    }

    /**
     * 데이터 출력
     *
     * @param string $name dynamic field name
     * @param array $args 데이터
     *
     * @return mixed
     */
    public function output($name, array $args)
    {
        $config = $this->config;

        return sprintf(
            '%s %s',
            $args[$config->get('id').'_address1'],
            $args[$config->get('id').'_address2'],
        );
    }

    protected function appendScript()
    {
        // 회원 정보 설정처럼 편집 폼을 AJAX로 불러오는 화면에서도 스타일이 적용되도록 async 목록에도 등록한다.
        XeFrontend::css(asset('assets/core/dynamic_fields/address/address.css'))->loadAsync()->load();

        // 카카오 우편번호 스크립트는 address.js 가 직접 불러온다.
        // AJAX 폼에서 XE 비동기 로더로 불러오면 jQuery 가 `?_=timestamp` 를 붙여 카카오가 허용되지 않는 파라미터 오류를 낸다.
        XeFrontend::js(asset('assets/core/dynamic_fields/address/address.js'))->location('body.prepend')->loadAsync()->load();
    }
}
