<?php

/**
 * Class XeStorage
 *
 * @category    Storage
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
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\User\UserInterface;

/**
 * Class XeStorage
 *
 * 파일 저장소(Storage) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static File upload(UploadedFile $uploaded, string $path, ?string $name = null, ?string $disk = null, ?UserInterface $user = null, mixed $option = [], bool $force = false) 파일 업로드
 * @method static File create(string $content, string $path, string $name, ?string $disk = null, ?string $originId = null, ?UserInterface $user = null, mixed $option = []) 파일 생성
 * @method static File|null find(string|int $id, array $columns = ['*']) 파일 ID로 파일 조회
 * @method static BinaryFileResponse download(File $file, ?string $name = null) 파일 다운로드
 * @method static StreamedResponse streamDownload(File $file, ?string $name = null) 파일 스트리밍 다운로드
 * @method static bool delete(File $file) 파일 삭제
 * @method static void bind(string|int $fileableId, File $file) 파일 연결
 * @method static void attach(string|int $fileableId, File $file) 파일 첨부
 * @method static Collection<int, File> fetchByFileable(string $fileableId, array<int, string> $columns = ['*']) 연결된 파일 목록 조회
 * @method static Collection<int, File> fetchIn(array<int, string> $ids, array<int, string> $columns = ['*']) 파일 ID 목록으로 파일 조회
 * @method static bool has(string|int $fileableId, File $file) 파일 연결 여부 확인
 * @method static bool isAttached(string|int $fileableId, File $file) 파일 첨부 여부 확인
 * @method static void unBind(string|int $fileableId, File $file, bool $remove = false) 파일 연결 해제
 * @method static void detach(string|int $fileableId, File $file, bool $remove = false) 파일 분리
 * @method static void unBindAll(string|int $fileableId, bool $remove = false) 대상의 모든 파일 연결 해제
 * @method static void detachAll(string|int $fileableId, bool $remove = false) 대상의 모든 파일 분리
 * @method static void sync(string|int $fileableId, array|string $fileIds = []) 파일 연결 동기화
 * @method static void syncEditor(string $targetId, string $instanceId, array $fileIds) 해당 편집기의 첨부만 동기화
 *
 * @see Storage
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeStorage extends Facade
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
        return Storage::class;
    }
}
