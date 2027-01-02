<?php

/**
 * Class MediaLibraryController
 *
 * @category    MediaLibrary
 * @package     App\Http\Controllers\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers\MediaLibrary;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\MediaLibrary\CreateMediaFolderRequest;
use App\Http\Requests\MediaLibrary\DropMediaItemsRequest;
use App\Http\Requests\MediaLibrary\MediaAdminRequest;
use App\Http\Requests\MediaLibrary\MediaFileUploadRequest;
use App\Http\Requests\MediaLibrary\MediaLibraryIndexRequest;
use App\Http\Requests\MediaLibrary\MediaUserRequest;
use App\Http\Requests\MediaLibrary\MoveMediaFilesRequest;
use App\Http\Requests\MediaLibrary\MoveMediaFolderRequest;
use App\Http\Requests\MediaLibrary\UpdateMediaFileRequest;
use App\Http\Requests\MediaLibrary\UpdateMediaFolderRequest;
use Exception;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Xpressengine\MediaLibrary\Actions\ReceiveUploadChunk;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\MediaLibraryHandler;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Storage\Storage;
use Xpressengine\User\Models\User;

/**
 * Class MediaLibraryController
 *
 * 미디어 라이브러리의 폴더/파일 조회와 변경 요청을 조율한다.
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryController extends Controller
{
    public function __construct(
        private readonly MediaLibraryHandler $mediaLibraryHandler,
    ) {
    }

    /**
     * 현재 요청자가 접근 가능한 폴더 경로, 폴더 목록, 파일 목록을 반환한다.
     */
    public function index(MediaLibraryIndexRequest $request): Presentable
    {
        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        $currentFolder = $this->resolveCurrentFolder($request->folderId(), $currentUser);

        // 검색 중에는 현재 폴더 기준 대신 키워드와 조회 모드 기준으로 폴더 목록을 구성한다.
        $folderList = $this->resolveFolderList(
            $currentFolder,
            $currentUser,
            $request->indexMode(),
            $request->keyword(),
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
    public function drop(DropMediaItemsRequest $request): Presentable
    {
        $this->assertAdminUser(
            $this->resolveCurrentUser($request),
        );

        $this->mediaLibraryHandler->dropItems(
            $request->targetIds(),
        );

        return XePresenter::makeApi();
    }

    /**
     * 관리자 요청에서 단일 폴더 정보를 하위 파일 수와 함께 반환한다.
     *
     * @noinspection PhpUnused
     */
    public function getFolder(MediaAdminRequest $_, string $folderId): Presentable
    {
        $folder = $this->mediaLibraryHandler->getFolderItem($folderId);

        $descendantFileCount = $this->mediaLibraryHandler->getChildHasFileCount(
            $folder,
        );

        $folder->setAttribute(
            'file_count',
            $descendantFileCount,
        );

        return XePresenter::makeApi([
            $folder,
        ]);
    }

    /**
     * 관리자 요청에서 새 폴더를 생성하고 생성 결과를 반환한다.
     *
     * @noinspection PhpUnused
     *
     * @throws Exception
     */
    public function createFolder(CreateMediaFolderRequest $request): Presentable
    {
        $this->assertAdminUser($this->resolveCurrentUser($request));

        $createdFolder = $this->mediaLibraryHandler->createFolder(
            $request->parentId(),
            $request->folderName(),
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
    public function moveFolder(MoveMediaFolderRequest $request, string $folderId): Presentable
    {
        $this->assertAdminUser($this->resolveCurrentUser($request));

        $destinationParentFolder = $this->mediaLibraryHandler->moveFolder(
            $folderId,
            $request->parentId(),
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
    public function updateFolder(UpdateMediaFolderRequest $request, string $folderId): Presentable
    {
        $this->mediaLibraryHandler->updateFolder(
            $folderId,
            $request->validated(),
        );

        return XePresenter::makeApi([
            'message' => xe_trans('xe::folderRenameMessage'),
        ]);
    }

    /**
     * 현재 요청자가 접근 가능한 단일 파일 정보를 반환한다.
     */
    public function getFile(MediaUserRequest $request, string $mediaLibraryFileId): Presentable
    {
        $mediaLibraryFile = $this->mediaLibraryHandler->getMediaLibraryFileItem(
            $mediaLibraryFileId,
            $request->currentUser,
        );

        return XePresenter::makeApi([$mediaLibraryFile]);
    }

    /**
     * 현재 요청자가 접근 가능한 파일의 메타데이터를 수정한다.
     *
     * @noinspection PhpUnused
     */
    public function updateFile(UpdateMediaFileRequest $request, string $mediaLibraryFileId): Presentable
    {
        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        // 파일 메타데이터 수정은 허용된 표시 필드만 handler로 전달한다.
        $this->mediaLibraryHandler->updateFile(
            $mediaLibraryFileId,
            $request->validated(),
            $currentUser,
        );

        return XePresenter::makeApi([
            'message' => xe_trans('xe::saved'),
            'media' => $this->mediaLibraryHandler->getMediaLibraryFileItem($mediaLibraryFileId, $currentUser),
        ]);
    }

    /**
     * 관리자 요청에서 선택한 파일을 다른 폴더로 이동한다.
     *
     * @noinspection PhpUnused
     *
     * @throws Exception
     */
    public function moveFile(MoveMediaFilesRequest $request): Presentable
    {
        $this->mediaLibraryHandler->moveMediaLibraryFile(
            $request->folderId(),
            $request->fileIds(),
        );

        return XePresenter::makeApi();
    }

    /**
     * 업로드 요청을 검증하고 현재 사용자 기준의 미디어 라이브러리 파일을 생성한다.
     *
     * @throws Throwable
     */
    public function upload(MediaFileUploadRequest $request): Presentable|JsonResponse
    {
        $currentUser = $this->resolveCurrentUser(
            $request,
        );

        $uploadAttributes = $this->resolveUploadAttributes($request, $currentUser);
        $id = $request->headers->get('X-XE-Upload-Id');

        if ($id !== null) {
            $chunks = app(ReceiveUploadChunk::class);

            if ($request->headers->has('X-XE-Upload-Cancel')) {
                $chunks->cancel($id, $currentUser);

                return response()->json(['cancelled' => true]);
            }

            $mediaLibraryFile = $chunks->receive(
                $id,
                (string) $request->headers->get('Content-Range'),
                $request->uploadedFile(),
                $currentUser,
                $uploadAttributes,
            );

            if ($mediaLibraryFile === null) {
                return response()->json(['complete' => false], 202);
            }
        } else {
            $mediaLibraryFile = $this->mediaLibraryHandler->uploadMediaLibraryFile(
                $request->uploadedFile(),
                $uploadAttributes,
                $currentUser,
            );
        }

        return XePresenter::makeApi([
            $mediaLibraryFile,
        ]);
    }

    /**
     * 현재 요청자가 접근 가능한 미디어 라이브러리 파일을 다운로드 응답으로 반환한다.
     */
    public function download(
        MediaUserRequest $request,
        string $mediaLibraryFileId,
        Storage $storage,
    ): BinaryFileResponse {
        $mediaLibraryFile = $this->mediaLibraryHandler->getMediaLibraryFileItem(
            $mediaLibraryFileId,
            $request->currentUser,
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
    public function modifyFile(MediaFileUploadRequest $request, string $originFileId): RedirectResponse|JsonResponse
    {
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
                $uploadFile = $request->uploadedFile();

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

        if (! $request->ajax() && ! $request->expectsJson()) {
            return redirect()->back();
        }

        return response()->json([
            'message' => xe_trans('xe::saved'),
            'media' => $this->mediaLibraryHandler->getMediaLibraryFileItem($originFileId, $currentUser),
        ]);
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
    private function resolveUploadAttributes(MediaFileUploadRequest $request, User $currentUser): array
    {
        $uploadAttributes = [];

        // 에디터에서 전달한 instance_id로 인스턴스 전용 폴더를 찾는다.
        $instanceId = $request->instanceId();

        if ($instanceId !== '') {
            $uploadAttributes['instance_id'] = $instanceId;
        }

        // 일반 사용자는 임의 folder_id로 업로드 위치를 바꾸지 못하게 하고, 관리자만 명시 폴더 업로드를 허용한다.
        if ($currentUser->isAdmin()) {
            $folderId = $request->folderId();

            if ($folderId !== '') {
                $uploadAttributes['folder_id'] = $folderId;
            }
        }

        return $uploadAttributes;
    }
}
