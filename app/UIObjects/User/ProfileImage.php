<?php

/**
 * Class ProfileImage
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

use App\Facades\XeFrontend;
use App\UIObjects\Form\FormImage;

/**
 * Class ProfileImage
 *
 * 사용자 프로필 이미지 업로드 UIObject를 렌더링한다.
 *
 * - FormImage 기본 동작 위에 profileImage 뷰를 바인딩한다.
 * - 프로필 이미지 업로드에 필요한 자산 목록을 명시적으로 관리한다.
 * - 상속한 업로드 동작과 정규화 로직을 그대로 사용한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ProfileImage extends FormImage
{
    /**
     * UIObject 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@profileImage';

    /**
     * 뷰 식별자.
     */
    protected string $view = 'uiobjects.user.profileImage';

    /**
     * 프로필 이미지 업로드에 사용할 JS 파일 목록이다.
     *
     * @var string[]
     */
    protected array $jsFiles = [
        'assets/vendor/jQuery-File-Upload/js/canvas-to-blob.min.js',
        'assets/vendor/jQuery-File-Upload/js/load-image.all.min.js',
        'assets/vendor/jQuery-File-Upload/js/vendor/jquery.ui.widget.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.iframe-transport.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload-ui.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload-process.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload-image.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload-audio.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload-video.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload-validate.js',
    ];

    /**
     * 프로필 이미지 업로드에 사용할 CSS 파일 목록이다.
     *
     * @var string[]
     */
    protected array $cssFiles = [
        'assets/vendor/jQuery-File-Upload/css/jquery.fileupload.css',
        'assets/vendor/jQuery-File-Upload/css/jquery.fileupload-ui.css',
    ];

    /**
     * 업로드 위젯의 js/css 자산을 화면에 주입한다.
     */
    protected function loadAssets(): void
    {
        XeFrontend::js($this->jsFiles)->appendTo(location: 'head')->load();
        XeFrontend::css($this->cssFiles)->load();
    }
}
