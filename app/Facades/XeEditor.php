<?php

/**
 * Class XeEditor
 *
 * @category    Editor
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\EditorHandler;

/**
 * Class XeEditor
 *
 * 에디터(Editor) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static array getAll() 등록된 에디터 ID 목록 조회
 * @method static void setDefaultEditorId(string $editorId) 기본 에디터 ID 설정
 * @method static void updateDefaultEditorId(string $editorId) 기본 에디터 ID 업데이트
 * @method static string getDefaultEditorId() 기본 에디터 ID 조회
 * @method static void setInstance($instanceId, $editorId) 인스턴스별 에디터 설정
 * @method static string getEditorId($instanceId) 인스턴스 ID로 에디터 ID 조회
 * @method static AbstractEditor get($instanceId) 인스턴스 ID로 에디터 조회
 *
 * @category    Editor
 * @package     Xpressengine\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class XeEditor extends Facade
{
    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return EditorHandler::class;
    }
}
