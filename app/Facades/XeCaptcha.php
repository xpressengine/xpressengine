<?php

/**
 * Class XeCaptcha
 *
 * @category    Captcha
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Captcha\Drivers\LocalCaptcha;
use Xpressengine\Captcha\Drivers\NaverCaptcha;
use Xpressengine\Captcha\Facades\Captcha;

/**
 * Xpressengine CAPTCHA Facade를 앱 레벨에서 재노출한다.
 *
 * @method static bool verify(?string $driverName = null) CAPTCHA 검증 수행
 * @method static string render(?string $driverName = null) CAPTCHA UI 렌더링
 * @method static bool available(?string $driverName = null) CAPTCHA 사용 가능 여부 확인
 * @method static array<int|string, string> errors(?string $driverName = null) CAPTCHA 오류 메시지 조회
 * @method static CaptchaDriver driver(?string $driverName = null) CAPTCHA 드라이버 조회
 * @method static GoogleRecaptcha createGoogleDriver() Google reCAPTCHA 드라이버 생성
 * @method static NaverCaptcha createNaverDriver() 네이버 CAPTCHA 드라이버 생성
 * @method static LocalCaptcha createLocalDriver() 로컬 CAPTCHA 드라이버 생성
 * @method static string getDefaultDriver() 기본 CAPTCHA 드라이버 이름 조회
 * @method static void setDefaultDriver(string $driverName) 기본 CAPTCHA 드라이버 이름 설정
 * @method static bool supportsDriver(string $driverName) CAPTCHA 드라이버 지원 여부 확인
 * @method static array<int, string> supportedDriverNames() 지원 가능한 CAPTCHA 드라이버 이름 목록 조회
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeCaptcha extends Captcha
{
}
