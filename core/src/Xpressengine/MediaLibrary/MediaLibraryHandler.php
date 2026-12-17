<?php

/**
 * MediaLibraryHandler.php
 *
 * PHP version 7
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\MediaLibrary;

use Auth;
use Exception;
use Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use XeDB;
use XeEditor;
use XeMedia;
use XeSite;
use XeStorage;
use Xpressengine\Http\Request;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFolderException;
use Xpressengine\MediaLibrary\Exceptions\UnableRootFolderException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Permission\Instance;
use Xpressengine\Storage\File;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Tree\NodePositionTrait;
use Xpressengine\User\Models\User;

/**
 * Class MediaLibraryHandler
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class MediaLibraryHandler
{
    use NodePositionTrait;

    const MODE_ADMIN = 1;

    const MODE_USER = 2;

    /** @var MediaLibraryFileRepository $files */
    protected $files;

    /** @var MediaLibraryFolderRepository $folders */
    protected $folders;

    /**
     * MediaLibraryHandler constructor.
     */
    public function __construct()
    {
        $this->files = app('xe.media_library.files');
        $this->folders = app('xe.media_library.folders');
    }

    /**
     * @param Request $request request
     *
     * @return \Illuminate\Database\Eloquent\Model
     * @throws Exception
     */
    public function createFolder(Request $request)
    {
        $this->requireAdmin();
        $parent = $this->getFolderItem($request->get('parent_id', ''));

        return XeDB::transaction(function () use ($parent, $request) {
            return $this->storeInstanceFolderItem($parent, $request->get('name'));
        });
    }

    private function requireAdmin(): void
    {
        if (! Auth::authenticate()->isAdmin()) {
            throw new AccessDeniedHttpException;
        }
    }

    private function requireMutableFolder(MediaLibraryFolder $folder): void
    {
        $this->requireAdmin();
        if ($folder->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundFolderException(statusCode: 404);
        }
        if ($folder->parent_id === '') {
            throw new UnableRootFolderException(statusCode: 403);
        }
    }

    /**
     * @param Request $request request
     * @param string $folderId folder id
     *
     * @return \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Eloquent\Model|object|null
     * @throws Exception
     */
    public function moveFolder(Request $request, $folderId)
    {
        $folder = $this->getFolderItem($folderId);
        $this->requireMutableFolder($folder);
        $parent = $this->getFolderItem($folder->parent_id);
        $destination = $this->getFolderItem($request->get('parent_id', ''));

        if ($folder->is($destination) || $folder->descendants()->where(function ($query) use ($destination) {
            $query->whereKey($destination->id)
                ->orWhere('site_key', '<>', XeSite::getCurrentSiteKey())
                ->orWhereNull('site_key');
        })->exists()) {
            throw new AccessDeniedHttpException;
        }

        XeDB::transaction(function () use ($folder, $parent, $destination) {
            $this->unlinkHierarchy($folder, $parent);
            $this->linkHierarchy($folder, $destination);
            $this->folders->update($folder, [
                'parent_id' => $destination->id,
                'ordering' => $this->nextOrdering($destination),
            ]);
        });

        return $destination;
    }

    /**
     * @param Request $request request
     * @param string $folderId folder id
     *
     * @return void
     */
    public function updateFolder(Request $request, $folderId)
    {
        $folderItem = $this->getFolderItem($folderId);
        $this->requireMutableFolder($folderItem);
        $this->folders->update($folderItem, $request->only('name'));
    }

    /**
     * @param Request $request request
     *
     * @return void
     * @throws Exception
     */
    public function dropItems(Request $request)
    {
        // 실제 파일 삭제는 롤백되지 않으므로 하위 폴더까지 모두 검사한 뒤 삭제한다.
        $files = $folders = [];
        foreach ($this->targetIds($request->get('target_ids')) as $id) {
            $folder = $this->folders->query()->find($id);
            if ($folder !== null) {
                $this->collectDeletion($folder, $files, $folders);
            } else {
                $file = $this->getFileForUpdate($id);
                $files[$file->id] = $file;
            }
        }

        XeDB::transaction(function () use ($files, $folders) {
            foreach ($files as $file) {
                $this->files->delete($file);
            }
            foreach ($folders as [$folder, $parent]) {
                $this->unlinkHierarchy($folder, $parent);
                $folder->ancestors(false)->detach();
                $this->folders->delete($folder);
            }
        });
    }

    private function targetIds($ids): array
    {
        // 기존 미디어 라이브러리는 선택한 ID 목록을 배열로 한 번 더 감싸기도 한다.
        $ids = Arr::flatten(Arr::wrap($ids));
        foreach ($ids as $id) {
            if (! is_string($id) || $id === '') {
                throw new NotFoundFileException(statusCode: 404);
            }
        }

        return array_unique($ids);
    }

    private function collectDeletion(MediaLibraryFolder $folder, array &$files, array &$folders): void
    {
        if (isset($folders[$folder->id])) {
            return;
        }

        $this->requireMutableFolder($folder);
        $parent = $this->getFolderItem($folder->parent_id);
        foreach ($folder->getChildren() as $child) {
            $this->collectDeletion($child, $files, $folders);
        }
        foreach ($folder->files as $file) {
            $this->authorizeFile($file, false);
            $files[$file->id] = $file;
        }
        $folders[$folder->id] = [$folder, $parent];
    }

    public function getInstanceFolderItem($instanceId)
    {
        $rootFolderItem = $this->folders->getRootFolderItem();

        $menuItem = app('xe.menu')->items()->find($instanceId);

        if ($menuItem !== null) {
            if ($menuItem->site_key !== XeSite::getCurrentSiteKey()) {
                throw new NotFoundFolderException(statusCode: 404);
            }
            $folderTitle = $menuItem['type'];

            $folderItem = $this->folders->query()->where(
                [
                    [
                        'parent_id',
                        $rootFolderItem->id,
                    ],
                    [
                        'name',
                        $folderTitle,
                    ],
                ],
            )->first();

            if ($folderItem === null) {
                $folderItem = $this->storeInstanceFolderItem($rootFolderItem, $folderTitle);
            }

            return $folderItem;
        } elseif (app('xe.config')->get('comment'.'.'.$instanceId) !== null) {
            $folderTitle = 'comment';

            $folderItem = $this->folders->query()->where(
                [
                    [
                        'parent_id',
                        $rootFolderItem->id,
                    ],
                    [
                        'name',
                        $folderTitle,
                    ],
                ],
            )->first();

            if ($folderItem === null) {
                $folderItem = $this->storeInstanceFolderItem($rootFolderItem, $folderTitle);
            }

            return $folderItem;
        }

        return $rootFolderItem;
    }

    /**
     * @param string $folderId folder id
     *
     * @return \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Eloquent\Model|object|null
     */
    public function getFolderItem($folderId)
    {
        $user = Auth::authenticate();
        if ($folderId === '' || $folderId === null) {
            return $this->folders->getRootFolderItem();
        }

        $folder = is_string($folderId) ? $this->folders->query()->find($folderId) : null;
        if ($folder === null || $folder->site_key !== XeSite::getCurrentSiteKey()
            || (! $user->isAdmin() && ($folder->parent_id !== '' || $folder->name !== '/'))) {
            throw new NotFoundFolderException(statusCode: 404);
        }

        return $folder;
    }

    /**
     * @param MediaLibraryFolder $targetFolderItem folder item
     * @param Request $request request
     *
     * @return Builder[]|Collection
     */
    public function getFolderList(MediaLibraryFolder $targetFolderItem, Request $request)
    {
        if (
            ! $request->user()->isAdmin()
            || (int) $request->get('index_mode', self::MODE_USER) !== self::MODE_ADMIN
        ) {
            return [];
        }

        if ($request->get('keyword', '') === '') {
            $folderList = $targetFolderItem->getChildren();
        } else {
            $folderList = $this->folders->getFolderItems($request);
        }

        foreach ($folderList as $folderItem) {
            $folderItem->setAttribute('file_count', $this->getChildHasFileCount($folderItem));
        }

        return $folderList;
    }

    /**
     * @param MediaLibraryFolder $parentFolderItem parent folder item
     *
     * @return int
     */
    public function getChildHasFileCount($parentFolderItem)
    {
        $this->requireAdmin();
        if ($parentFolderItem->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundFolderException(statusCode: 404);
        }
        $count = $this->files->query()->where('folder_id', $parentFolderItem->id)->count();

        foreach ($parentFolderItem->getChildren() as $child) {
            $count += $this->getChildHasFileCount($child);
        }

        return $count;
    }

    /**
     * @param MediaLibraryFolder $folderItem target folder item
     *
     * @return array
     */
    public function getFolderPath(MediaLibraryFolder $folderItem)
    {
        $paths = [];
        $ancestors = $folderItem->ancestors(false)
            ->where('site_key', XeSite::getCurrentSiteKey())
            ->orderBy($folderItem->getDepthName())->get();

        /** @var MediaLibraryFolder $ancestor */
        foreach ($ancestors->reverse() as $ancestor) {
            $paths[] = [
                'id' => $ancestor->id,
                'name' => $ancestor->name,
            ];
        }

        return $paths;
    }

    /**
     * @param MediaLibraryFolder $folderItem folder item
     * @param Request $request request
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getMediaLibraryFileList(MediaLibraryFolder $folderItem, Request $request)
    {
        $attributes = $request->all();

        $isSearchState = false;

        $searchAbles = [
            'keyword',
            'startDate',
            'endDate',
            'mime',
        ];

        foreach ($searchAbles as $searchAble) {
            if (array_key_exists($searchAble, $attributes) == true) {
                $isSearchState = true;

                break;
            }
        }

        if (! $request->user()->isAdmin()) {
            $attributes['index_mode'] = MediaLibraryHandler::MODE_USER;
        }

        if ($isSearchState === false) {
            if (
                isset($attributes['index_mode'])
                && $attributes['index_mode'] == MediaLibraryHandler::MODE_ADMIN
            ) {
                $attributes['folder_id'] = $folderItem->id;
            } else {
                $rootFolderItem = $this->folders->getRootFolderItem();

                if ($rootFolderItem->id !== $folderItem->id) {
                    $attributes['folder_id'] = $folderItem->id;
                }
            }

            if ($request->has('per_page') === true) {
                $attributes['per_page'] = $request->get('per_page');
            }
        }

        $files = $this->files->getItems($attributes);

        $files->each(function ($item) {
            $this->files->setCommonFileVisible($item);
        });

        $files->setCollection(
            $files->getCollection()->filter(function (MediaLibraryFile $mediaLibraryFile) {
                $disk = Storage::disk($mediaLibraryFile->file->disk);
                $path = $mediaLibraryFile->file->getPathname();

                return $mediaLibraryFile->file !== null && $disk->exists($path);
            })->values(),
        );

        return $files;
    }

    /**
     * @param string $mediaLibraryFileId file id
     *
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function getMediaLibraryFileItem($mediaLibraryFileId)
    {
        $file = $this->files->query()->find($mediaLibraryFileId);
        $this->authorizeFile($file, true);
        $this->files->setCommonFileVisible($file);

        return $file;
    }

    public function getFileForUpdate(string $id): MediaLibraryFile
    {
        $file = $this->files->query()->find($id);
        $this->authorizeFile($file, false);

        return $file;
    }

    private function authorizeFile(?MediaLibraryFile $file, bool $allowShared): void
    {
        $user = Auth::authenticate();
        $site = XeSite::getCurrentSiteKey();
        if ($file === null || $file->site_key !== $site) {
            throw new NotFoundFileException(statusCode: 404);
        }

        // 첨부 여부는 라이브러리 권한이 아니다. 명시적으로 공유된 파일도 조회·다운로드만 허용한다.
        if (! $user->isAdmin() && $file->user_id !== $user->getId()
            && (! $allowShared || Gate::denies('view', new Instance('media_library.'.$file->id, $site)))) {
            throw new NotFoundFileException(statusCode: 404);
        }

        if ($file->file?->site_key !== $site
            || (! $allowShared && $file->origin_file_id !== null && $file->originFile?->site_key !== $site)) {
            throw new NotFoundFileException(statusCode: 404);
        }
    }

    /**
     * @param Request $request request
     * @param string $mediaLibraryFileId file id
     *
     * @return void
     */
    public function updateFile(Request $request, $mediaLibraryFileId)
    {
        $mediaLibraryFileItem = $this->getFileForUpdate($mediaLibraryFileId);

        $attribute = $request->only([
            'title',
            'alt_text',
            'caption',
            'description',
        ]);

        $this->files->update($mediaLibraryFileItem, $attribute);
    }

    public function uploadModifyFile(Request $request, $mediaLibraryFile)
    {
        $uploadFile = $request->file('file');

        $mediaLibraryConfig = config('xe.media.mediaLibrary');

        // file size check
        if (
            $mediaLibraryConfig['max_size'] != null
            && $mediaLibraryConfig['max_size'] != ''
            && $mediaLibraryConfig['max_size'] * 1_024 * 1_024 < $uploadFile->getSize()
        ) {
            throw new HttpException(
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
                xe_trans('xe::msgMaxFileSize', [
                    'fileMaxSize' => $mediaLibraryConfig['max_size'],
                    'uploadFileName' => $uploadFile->getClientOriginalName(),
                ]),
            );
        }

        // file extension check
        $disallowExtensions = array_map(function ($v) {
            return trim($v);
        }, explode(',', $mediaLibraryConfig['disallow_extensions']));

        if (array_search('*', $disallowExtensions) === true
            || in_array(strtolower($uploadFile->getClientOriginalExtension()), $disallowExtensions)) {
            throw new HttpException(
                Response::HTTP_NOT_ACCEPTABLE,
                xe_trans('xe::msgImpossibleUploadingFiles', [
                    'extensions' => $mediaLibraryConfig['disallow_extensions'],
                    'uploadFileName' => $uploadFile->getClientOriginalName(),
                ]),
            );
        }

        $file = XeStorage::upload($uploadFile, 'public/media_library/modify', null, 'media');
        XeStorage::bind($mediaLibraryFile->id, $file);

        return $file;
    }

    public function storeMediaLibraryFile(
        $uploadFile,
        $args,
        User $user,
        $force = false,
    ) {

        $mediaLibraryConfig = config('xe.media.mediaLibrary');

        // file size check
        if (
            $mediaLibraryConfig['max_size'] != null
            && $mediaLibraryConfig['max_size'] != ''
            && $mediaLibraryConfig['max_size'] * 1_024 * 1_024 < $uploadFile->getSize()
        ) {
            throw new HttpException(
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
                xe_trans('xe::msgMaxFileSize', [
                    'fileMaxSize' => $mediaLibraryConfig['max_size'],
                    'uploadFileName' => $uploadFile->getClientOriginalName(),
                ]),
            );
        }

        // file extension check
        $disallowExtensions = array_map(function ($v) {
            return trim($v);
        }, explode(',', $mediaLibraryConfig['disallow_extensions']));

        if (array_search('*', $disallowExtensions) === true
            || in_array(strtolower($uploadFile->getClientOriginalExtension()), $disallowExtensions)) {
            throw new HttpException(
                Response::HTTP_NOT_ACCEPTABLE,
                xe_trans('xe::msgImpossibleUploadingFiles', [
                    'extensions' => $mediaLibraryConfig['disallow_extensions'],
                    'uploadFileName' => $uploadFile->getClientOriginalName(),
                ]),
            );
        }

        $instanceId = Arr::get($args, 'instance_id');
        $folder = $instanceId
            ? $this->getInstanceFolderItem($instanceId)
            : $this->getFolderItem(Arr::get($args, 'folder_id'));

        $file = XeStorage::upload($uploadFile, 'public/media_library', null, 'media', null, [], $force);

        try {
            return $this->registerUploadedFile($file, $uploadFile, $folder, $user);
        } catch (Throwable $error) {
            // DB 롤백 전에 파생 파일을 조회할 수 있을 때 원본과 썸네일을 함께 삭제한다.
            try {
                XeStorage::delete($file);
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }

            throw $error;
        }
    }

    /**
     * @param Request $request request
     *
     * @return \Illuminate\Database\Eloquent\Model
     * @throws Exception
     */
    public function uploadMediaLibraryFile(Request $request)
    {
        $user = Auth::authenticate();
        $args = $request->only('instance_id', 'folder_id');
        if ($instanceId = $args['instance_id'] ?? null) {
            if (! is_string($instanceId)
                || Gate::denies('upload', new Instance(XeEditor::getPermKey($instanceId)))
                || ! XeEditor::get($instanceId)->getConfig()->get('uploadActive')) {
                throw new AccessDeniedHttpException;
            }
        }

        return $this->storeMediaLibraryFile($request->file('file'), $args, $user);
    }

    /**
     * @param Request $request request
     *
     * @return void
     * @throws Exception
     */
    public function moveMediaLibraryFile(Request $request)
    {
        $targetFolder = $this->getFolderItem($request->get('folder_id', ''));
        $files = [];
        foreach ($this->targetIds($request->get('file_id')) as $id) {
            $files[] = $this->getFileForUpdate($id);
        }

        XeDB::transaction(function () use ($files, $targetFolder) {
            foreach ($files as $file) {
                $this->files->update($file, ['folder_id' => $targetFolder->id]);
            }
        });
    }

    public function swapImageFile(MediaLibraryFile $originalMediaLibraryFile, File $newFile)
    {
        $imageHandler = XeMedia::image();

        $originFile = $originalMediaLibraryFile->file;
        $originImage = XeMedia::make($originFile);
        $newImage = XeMedia::make($newFile);

        $dirtyAttributes = $originFile->getDirty();

        foreach ($dirtyAttributes as $key => $dirtyAttribute) {
            if (isset($originFile->{$key}) === true) {
                unset($originFile[$key]);
            }
        }

        $newImageThumbnails = $imageHandler->getThumbnails($newImage);
        $originImageThumbnails = $imageHandler->getThumbnails($originImage);

        // 기존 썸네일 파일 정보 교체
        foreach ($originImageThumbnails as $originImageThumbnail) {
            $originImageThumbnailCode = $originImageThumbnail->meta->code;

            $newImageThumbnail = $newImageThumbnails->filter(
                function ($newImageThumbnail) use ($originImageThumbnailCode) {
                    return $newImageThumbnail->meta->code === $originImageThumbnailCode;
                },
            )->first();

            if ($newImageThumbnail == null) {
                continue;
            }

            // 파일 교체
            $this->swapFile($originImageThumbnail, $newImageThumbnail);

            $originImageThumbnailAttributes = array_diff_key(
                $originImageThumbnail->meta->getAttributes(),
                array_flip([
                    'id',
                    'file_id',
                ]),
            );

            $newImageThumbnailAttributes = array_diff_key(
                $newImageThumbnail->meta->getAttributes(),
                array_flip([
                    'id',
                    'file_id',
                ]),
            );

            $tempThumbnailAttributes = $originImageThumbnailAttributes;
            $originImageThumbnailAttributes = $newImageThumbnailAttributes;
            $newImageThumbnailAttributes = $tempThumbnailAttributes;

            $newImageThumbnail->meta->update($newImageThumbnailAttributes);
            $originImageThumbnail->meta->update($originImageThumbnailAttributes);
        }

        // 파일 교체
        $this->swapFile($originFile, $newFile);

        // 파일 정보 변경
        $originFileSize = $originFile->getAttribute('size');
        $newFileSize = $newFile->getAttribute('size');

        $tempSize = $originFileSize;
        $originFileSize = $newFileSize;
        $newFileSize = $tempSize;

        $originFile->update(['size' => $originFileSize]);
        $newFile->update(['size' => $newFileSize]);

        $originImageMetaAttributes = array_diff_key(
            $originImage->meta->getAttributes(),
            array_flip([
                'id',
                'file_id',
            ]),
        );

        $newImageMetaAttributes = array_diff_key(
            $newImage->meta->getAttributes(),
            array_flip([
                'id',
                'file_id',
            ]),
        );

        $tempImageMetaAttributes = $originImageMetaAttributes;
        $originImageMetaAttributes = $newImageMetaAttributes;
        $newImageMetaAttributes = $tempImageMetaAttributes;

        $originImage->meta->update($originImageMetaAttributes);
        $newImage->meta->update($newImageMetaAttributes);

        // 이미지를 여러번 수정 하더라도 최초에 업로드한 파일만 저장
        if ($originalMediaLibraryFile['origin_file_id'] === null) {
            $originalMediaLibraryFile->update(['origin_file_id' => $newImage->id]);
        } else {
            // 최초 수정한 파일이 아니면 변경 후 삭제 처리
            XeStorage::unBind($originalMediaLibraryFile['id'], $newImage, true);
        }
    }

    private function nextOrdering(MediaLibraryFolder $parent): int
    {
        return ($this->folders->query()->where('parent_id', $parent->id)->max('ordering') ?? -1) + 1;
    }

    private function storeInstanceFolderItem($parentFolderItem, $folderTitle)
    {
        $folderAttribute = [
            'parent_id' => $parentFolderItem->id,
            'disk' => $parentFolderItem->disk,
            'name' => $folderTitle,
            'ordering' => $this->nextOrdering($parentFolderItem),
        ];

        $folderItem = $this->folders->storeItem($folderAttribute);

        $folderItem->ancestors()->attach($folderItem->getKey(), [$folderItem->getDepthName() => 0]);
        $this->linkHierarchy($folderItem, $parentFolderItem);

        return $folderItem;
    }

    private function registerUploadedFile(
        File $file,
        $uploadFile,
        MediaLibraryFolder $folderItem,
        User $user,
    ) {
        if (XeMedia::is($file) == true) {
            $media = XeMedia::make($file);
            XeMedia::createThumbnails($media);
        }

        $fileAttribute = [
            'file_id' => $file->id,
            'folder_id' => $folderItem->id,
            'user_id' => $user->getId(),
            'title' => $uploadFile->getClientOriginalName(),
            'ext' => $uploadFile->getClientOriginalExtension(),
        ];

        $mediaLibraryFileItem = $this->files->storeItem($fileAttribute);

        XeStorage::bind($mediaLibraryFileItem->id, $file);
        $this->files->setCommonFileVisible($mediaLibraryFileItem);

        return $mediaLibraryFileItem;
    }

    private function swapFile($originFile, $newFile)
    {
        $originFilePath = config(
            'filesystems.disks.'.$originFile->disk.'.root',
        ).DIRECTORY_SEPARATOR.$originFile->path.DIRECTORY_SEPARATOR;

        $newFilePath = config(
            'filesystems.disks.'.$newFile->disk.'.root',
        ).DIRECTORY_SEPARATOR.$newFile->path.DIRECTORY_SEPARATOR;

        $tempFileName = app('xe.keygen')->generate();

        rename($originFilePath.$originFile->filename, $newFilePath.$tempFileName);
        rename($newFilePath.$newFile->filename, $originFilePath.$originFile->filename);
        rename($newFilePath.$tempFileName, $newFilePath.$newFile->filename);
    }
}
