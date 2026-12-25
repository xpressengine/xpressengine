<?php

/**
 * Interface CaptchaDriver
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Contracts;

/**
 * Interface CaptchaDriver
 *
 * CAPTCHA 드라이버가 따라야 하는 공통 계약이다.
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface CaptchaDriver
{
    /**
     * 설정 화면이나 UI에 노출할 드라이버 이름을 반환한다.
     *
     * @return string 표시용 드라이버명
     */
    public function getName(): string;

    /**
     * 드라이버 선택 맥락에서 보여줄 짧은 설명을 반환한다.
     *
     * @return string 드라이버 설명
     */
    public function getDescription(): string;

    /**
     * 현재 요청에 포함된 CAPTCHA 응답을 검증한다.
     *
     * @return bool 검증 성공 여부
     */
    public function verify(): bool;

    /**
     * 필수 설정과 런타임 의존성이 갖춰졌는지 판단한다.
     *
     * @return bool 사용 가능 여부
     */
    public function available(): bool;

    /**
     * 직전 검증 시도에서 수집한 오류 목록을 반환한다.
     *
     * @return array<int|string, string>
     */
    public function errors(): array;

    /**
     * 드라이버별 CAPTCHA UI 마크업을 생성한다.
     *
     * @return string 렌더링 HTML
     */
    public function render(): string;

    /**
     * 요청 본문에서 CAPTCHA 값을 읽을 입력 필드 이름을 반환한다.
     *
     * @return string 입력 필드명
     */
    public function getInputName(): string;
}
