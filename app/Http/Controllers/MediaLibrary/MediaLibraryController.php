<?php

/**
 * Class MediaLibraryController
 *
 * @category    MediaLibrary
 * @package     App\Http\Controllers\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers\MediaLibrary;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Xpressengine\Http\Request;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\MediaLibraryHandler;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFileBuilder;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Rules\MediaLibraryFileUploadRule;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Storage\Rules\StorageFileUploadRule;
use Xpressengine\Storage\Storage;
use Xpressengine\User\Models\User;

/**
 * 미디어 라이브러리의 폴더/파일 조회와 변경 요청을 조율한다.
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryController extends Controller
{
    public function __construct(private readonly MediaLibraryHandler $mediaLibraryHandler)
    {
    }

    /**
     * 현재 요청자가 접근 가능한 폴더 경로, 폴더 목록, 파일 목록을 반환한다.
     */
    public function index(Request $request): Presentable
    {
        $this->validate($request, [
            'folder_id' => 'sometimes|nullable|string',
            'index_mode' => 'sometimes|integer',
            'keyword' => 'sometimes|nullable|string',
            'target' => ['sometimes', 'nullable', 'string', Rule::in(MediaLibraryFileBuilder::SEARCHABLE_COLUMNS)],
        ]);

        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        $folderId = (string) $request->query(key: 'folder_id', default: '');
        $currentFolder = $this->resolveCurrentFolder($folderId, $currentUser);

        $indexMode = (int) $request->input(
            key: 'index_mode',
            default: MediaLibraryIndexMode::USER,
        );

        $keyword = (string) $request->input(
            key: 'keyword',
            default: '',
        );

        // 검색 중에는 현재 폴더 기준 대신 키워드와 조회 모드 기준으로 폴더 목록을 구성한다.
        $folderList = $this->resolveFolderList(
            $currentFolder,
            $currentUser,
            $indexMode,
            $keyword,
        );

        $folderPath = $this->mediaLibraryHandler->getFolderPath($currentFolder);

        $fileList = $this->mediaLibraryHandler->getMediaLibraryFileList(
            $currentFolder,
            $request->all(),
            $currentUser,
        );

        return XePresenter::makeApi([
            'path' => $folderPath,
            'folder' => $folderList,
            'file' => $fileList,
        ]);
    }

    /**
     * 관리자 요청에서 선택한 폴더/파일 항목을 삭제한다.
     *
     * @throws Exception
     */
    public function drop(Request $request): Presentable
    {
        $this->validate($request, [
            'target_ids' => 'required',
        ]);

        $this->assertAdminUser($this->resolveCurrentUser($request));

        $this->mediaLibraryHandler->dropItems(
            (array) $request->input('target_ids', []),
        );

        return XePresenter::makeApi();
    }

    /**
     * 관리자 요청에서 단일 폴더 정보를 하위 파일 수와 함께 반환한다.
     *
     * @noinspection PhpUnused
     */
    public function getFolder(Request $request, string $folderId): Presentable
    {
        $this->assertAdminUser($this->resolveCurrentUser($request));

        $folder = $this->mediaLibraryHandler->getFolderItem($folderId);
        $descendantFileCount = $this->mediaLibraryHandler->getChildHasFileCount($folder);

        $folder->setAttribute(
            'file_count',
            $descendantFileCount,
        );

        return XePresenter::makeApi([$folder]);
    }

    /**
     * 관리자 요청에서 새 폴더를 생성하고 생성 결과를 반환한다.
     *
     * @noinspection PhpUnused
     *
     * @throws Exception
     */
    public function createFolder(Request $request): Presentable
    {
        $this->validate($request, [
            'parent_id' => 'sometimes|nullable|string',
            'name' => 'required|string',
        ]);

        $this->assertAdminUser($this->resolveCurrentUser($request));

        $parentId = (string) $request->input('parent_id', '');
        $name = (string) $request->input('name');

        $createdFolder = $this->mediaLibraryHandler->createFolder(
            $parentId,
            $name,
        );

        return XePresenter::makeApi([$createdFolder]);
    }

    /**
     * 관리자 요청에서 폴더를 새 부모 아래로 이동하고 새 부모 정보를 반환한다.
     *
     * @throws Exception
     *
     * @noinspection PhpUnused
     */
    public function moveFolder(Request $request, string $folderId): Presentable
    {
        $this->validate($request, [
            'parent_id' => 'required|string',
        ]);

        $this->assertAdminUser($this->resolveCurrentUser($request));

        $destinationParentFolder = $this->mediaLibraryHandler->moveFolder(
            $folderId,
            (string) $request->input('parent_id'),
        );

        return XePresenter::makeApi([
            $destinationParentFolder,
        ]);
    }

    /**
     * 관리자 요청에서 폴더 메타데이터를 수정한다.
     *
     * @noinspection PhpUnused
     */
    public function updateFolder(Request $request, string $folderId): Presentable
    {
        $this->assertAdminUser($this->resolveCurrentUser($request));

        $this->mediaLibraryHandler->updateFolder(
            $folderId,
            $request->except('_token'),
        );

        return XePresenter::makeApi([
            'message' => xe_trans('xe::folderRenameMessage'),
        ]);
    }

    /**
     * 현재 요청자가 접근 가능한 단일 파일 정보를 반환한다.
     */
    public function getFile(Request $request, string $mediaLibraryFileId): Presentable
    {
        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        $mediaLibraryFile = $this->mediaLibraryHandler->getMediaLibraryFileItem(
            $mediaLibraryFileId,
            $currentUser,
        );

        return XePresenter::makeApi([$mediaLibraryFile]);
    }

    /**
     * 현재 요청자가 접근 가능한 파일의 메타데이터를 수정한다.
     *
     * @noinspection PhpUnused
     */
    public function updateFile(Request $request, string $mediaLibraryFileId): Presentable
    {
        $this->validate($request, [
            'title' => 'required|string',
            'caption' => 'sometimes|nullable|string',
            'alt_text' => 'sometimes|nullable|string',
            'description' => 'sometimes|nullable|string',
        ]);

        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        // 파일 메타데이터 수정은 허용된 표시 필드만 handler로 전달한다.
        $this->mediaLibraryHandler->updateFile(
            $mediaLibraryFileId,
            $request->only([
                'title',
                'caption',
                'alt_text',
                'description',
            ]),
            $currentUser,
        );

        return XePresenter::makeApi([
            'message' => xe_trans('xe::fileInformationUpdateMessage'),
        ]);
    }

    /**
     * 관리자 요청에서 선택한 파일을 다른 폴더로 이동한다.
     *
     * @noinspection PhpUnused
     *
     * @throws Exception
     */
    public function moveFile(Request $request): Presentable
    {
        $this->assertAdminUser($this->resolveCurrentUser($request));

        $folderId = (string) $request->input(
            'folder_id',
            '',
        );

        $fileIds = (array) $request->input(
            'file_id',
            $request->input('file_ids', []),
        );

        // 선택된 파일들은 관리자 요청의 대상 폴더로 일괄 이동한다.
        $this->mediaLibraryHandler->moveMediaLibraryFile(
            $folderId,
            $fileIds,
        );

        return XePresenter::makeApi();
    }

    /**
     * 업로드 요청을 검증하고 현재 사용자 기준의 미디어 라이브러리 파일을 생성한다.
     *
     * @throws Throwable
     */
    public function upload(Request $request): Presentable
    {
        // Storage 공통 업로드 검증을 먼저 통과한 뒤 미디어 라이브러리 전용 정책을 적용한다.
        $this->validate($request, [
            'file' => [
                'required',
                'file',
                StorageFileUploadRule::make(),
                MediaLibraryFileUploadRule::make(),
            ],
        ]);

        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        $uploadFile = $this->resolveUploadedFile($request);

        $uploadAttributes = $this->resolveUploadAttributes(
            $request,
            $currentUser,
        );

        $mediaLibraryFile = $this->mediaLibraryHandler->uploadMediaLibraryFile(
            $uploadFile,
            $uploadAttributes,
            $currentUser,
        );

        return XePresenter::makeApi([
            $mediaLibraryFile,
        ]);
    }

    /**
     * 현재 요청자가 접근 가능한 미디어 라이브러리 파일을 다운로드 응답으로 반환한다.
     */
    public function download(Request $request, string $mediaLibraryFileId, Storage $storage): BinaryFileResponse
    {
        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        $mediaLibraryFile = $this->mediaLibraryHandler->getMediaLibraryFileItem(
            $mediaLibraryFileId,
            $currentUser,
        );

        if ($mediaLibraryFile->file === null) {
            throw new NotFoundFileException;
        }

        return $storage->download(
            $mediaLibraryFile->file,
        );
    }

    /**
     * 현재 요청자가 접근 가능한 기존 미디어 파일을 새 업로드 파일로 교체한다.
     *
     * @throws Throwable
     *
     * @noinspection PhpUnused
     */
    public function modifyFile(Request $request, string $originFileId): RedirectResponse
    {
        // Storage 공통 업로드 검증을 먼저 통과한 뒤 미디어 라이브러리 전용 정책을 적용한다.
        $this->validate($request, [
            'file' => [
                'required',
                'file',
                StorageFileUploadRule::make(),
                MediaLibraryFileUploadRule::make(),
            ],
        ]);

        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        // 교체 대상 파일은 현재 요청자가 접근 가능한 미디어 라이브러리 항목으로 먼저 확정한다.
        $originalMediaLibraryFile = $this->mediaLibraryHandler->getMediaLibraryFileItem(
            $originFileId,
            $currentUser,
        );

        // 새 파일 저장과 기존 이미지 연결 교체는 한 작업으로 성공하거나 함께 롤백되어야 한다.
        XeDB::transaction(
            function () use ($request, $originalMediaLibraryFile): void {
                $uploadFile = $this->resolveUploadedFile($request);

                $replacementImageFile = $this->mediaLibraryHandler->uploadModifyFile(
                    $uploadFile,
                    $originalMediaLibraryFile,
                );

                $this->mediaLibraryHandler->swapImageFile(
                    $originalMediaLibraryFile,
                    $replacementImageFile,
                );
            },
        );

        return redirect()->back();
    }

    private function resolveCurrentFolder(string $folderId, User $currentUser): MediaLibraryFolder
    {
        if (! $currentUser->isAdmin()) {
            return $this->mediaLibraryHandler->getFolderItem('');
        }

        return $this->mediaLibraryHandler->getFolderItem($folderId);
    }

    private function assertAdminUser(User $currentUser): void
    {
        if ($currentUser->isAdmin()) {
            return;
        }

        throw new HttpException(
            statusCode: HttpFoundationResponse::HTTP_FORBIDDEN,
            message: xe_trans('xe::msgNotPermitted'),
        );
    }

    /**
     * 현재 사용자와 조회 모드에 맞는 폴더 목록을 반환한다.
     *
     * 일반 사용자가 관리자 조회 모드를 요청하지 않은 경우 폴더 목록을 노출하지 않는다.
     */
    private function resolveFolderList(
        MediaLibraryFolder $currentFolder,
        User $currentUser,
        int $indexMode,
        string $keyword,
    ): array|EloquentCollection {
        // 일반 사용자 기본 조회에서는 폴더 트리를 숨기고 파일 목록만 노출한다.
        if (! $currentUser->isAdmin() && ! MediaLibraryIndexMode::isAdmin($indexMode)) {
            return [];
        }

        return $this->mediaLibraryHandler->getFolderList(
            $currentFolder,
            $currentUser,
            $indexMode,
            $keyword,
        );
    }

    /**
     * 요청의 file 입력을 Symfony 업로드 파일로 확정한다.
     *
     * @throws HttpException 업로드 파일 입력이 유효하지 않은 경우
     */
    private function resolveUploadedFile(Request $request): UploadedFile
    {
        $uploadFile = $request->file('file');

        if ($uploadFile instanceof UploadedFile) {
            return $uploadFile;
        }

        throw new HttpException(
            statusCode: HttpFoundationResponse::HTTP_BAD_REQUEST,
            message: xe_trans('xe::msgInvalidUploadedFile'),
        );
    }

    /**
     * 현재 요청 사용자를 미디어 라이브러리 도메인이 기대하는 User 모델로 해석한다.
     */
    private function resolveCurrentUser(Request $request): User
    {
        $currentUser = $request->user();

        if ($currentUser instanceof User) {
            return $currentUser;
        }

        throw new HttpException(
            statusCode: HttpFoundationResponse::HTTP_UNAUTHORIZED,
            message: xe_trans('xe::msgNotPermitted'),
        );
    }

    /**
     * 일반 사용자 업로드는 instance 맥락만 허용하고, 임의 folder_id 지정은 관리자에게만 연다.
     *
     * @return array{
     *     instance_id?: string,
     *     folder_id?: string
     * }
     */
    private function resolveUploadAttributes(Request $request, User $currentUser): array
    {
        $uploadAttributes = [];

        // 에디터에서 전달한 instance_id로 인스턴스 전용 폴더를 찾는다.
        $instanceId = (string) $request->input(
            key: 'instance_id',
            default: '',
        );

        if ($instanceId !== '') {
            $uploadAttributes['instance_id'] = $instanceId;
        }

        // 일반 사용자는 임의 folder_id로 업로드 위치를 바꾸지 못하게 하고, 관리자만 명시 폴더 업로드를 허용한다.
        if ($currentUser->isAdmin()) {
            $folderId = (string) $request->input('folder_id', '');

            if ($folderId !== '') {
                $uploadAttributes['folder_id'] = $folderId;
            }
        }

        return $uploadAttributes;
    }
}
