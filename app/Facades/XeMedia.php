<?php

/**
 * Class XeMedia
 *
 * @category    Media
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Media\Handlers\ImageHandler;
use Xpressengine\Media\Handlers\MediaHandler;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Media;
use Xpressengine\Storage\Models\File;

/**
 * Class XeMedia
 *
 * 미디어(Media) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static MediaHandler getHandler(string $type) 미디어 타입에 해당하는 Handler 반환
 * @method static MediaHandler getHandlerByFile(File $file) 파일에 해당하는 미디어 Handler 반환
 * @method static string|null getFileType(File $file) 파일의 미디어 타입 반환
 * @method static MediaHandler getHandlerByMedia(Media $media) 미디어 객체에 해당하는 Handler 반환
 * @method static Media make(File $file) 파일을 타입에 맞는 미디어 객체로 재생성
 * @method static Media cast(File $file) 파일을 미디어 타입으로 변환
 * @method static bool is(File $file) 파일이 미디어 파일인지 확인
 * @method static bool delete(Media $media) 미디어 삭제
 * @method static void metaDelete(Media $media) 미디어 메타데이터 삭제
 * @method static Collection|array createThumbnails(Media $media, string|null $type = null, array|null $dimensions = null, string|null $path = null, string|null $disk = null, array $option = []) 섬네일 생성
 * @method static Collection getDerives(Media $media) 동적으로 생성된 파생 미디어 파일 반환
 * @method static void extend(string $type, MediaHandler $handler) 미디어 핸들러 추가 또는 변경
 * @method static ImageHandler images() 이미지 핸들러 반환
 *
 * @see MediaManager
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeMedia extends Facade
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
        return MediaManager::class;
    }
}
