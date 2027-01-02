<?php

/**
 * Class XeEditor
 *
 * @category    Editor
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Storage\Models\File;

/**
 * Class XeEditor
 *
 * 에디터(Editor) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static array<string, string> getAll() 에디터 ID별 클래스 이름 조회
 * @method static string getDefaultEditorId() 기본 에디터 ID 조회
 * @method static void setInstance(string $instanceId, string|null $editorId) null을 지정하면 기본 에디터 사용
 * @method static string|null getEditorId(string $instanceId) 인스턴스에 직접 지정한 에디터 ID 조회
 * @method static AbstractEditor get(string $instanceId) 인스턴스 지정이 없으면 기본 에디터 반환
 * @method static ConfigEntity getConfig(string $instanceId) 인스턴스 설정 조회
 * @method static ConfigEntity getGlobalConfig() 전역 에디터 설정 조회
 * @method static ConfigEntity setGlobalConfig(array $data) 전역 에디터 설정 저장
 * @method static list<File> getFiles(string $targetId, ?string $instanceId = null) 에디터에 첨부한 파일 조회
 *
 * @see EditorHandler
 *
 * @category    Editor
 * @package     Xpressengine\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeEditor extends Facade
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
