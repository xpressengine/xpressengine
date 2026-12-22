<?php

/**
 * Class EditorController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use Exception;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Editor\Rules\EditorFileUploadRule;
use Xpressengine\Http\Request;
use Xpressengine\Media\MediaManager;
use Xpressengine\Permission\Instance as PermissionInstance;
use Xpressengine\Permission\PermissionSupport;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Storage\Rules\StorageFileUploadRule;
use Xpressengine\Storage\Storage;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Exceptions\InvalidArgumentException;
use Xpressengine\Tag\TagHandler;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserHandler;

/**
 * 에디터 설정, 파일 업로드, 태그/멘션 자동완성 요청을 조율한다.
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorController extends Controller
{
    use PermissionSupport;

    public function __construct(
        private readonly Storage $storage,
        private readonly EditorHandler $editorHandler,
        private readonly MediaManager $mediaManager,
    ) {
    }

    /**
     * 개별 에디터 instance의 활성 에디터 타입을 저장한다.
     */
    public function setting(Request $request, string $instanceId): RedirectResponse
    {
        $this->validate($request, [
            'editorId' => 'required|string',
        ]);

        $editorId = $request->input('editorId');

        $this->editorHandler->setInstance(
            $instanceId,
            $editorId,
        );

        return redirect()->back();
    }

    /**
     * 개별 에디터 instance의 상세 설정 화면을 렌더링한다.
     *
     * @param string $instanceId 에디터 instance 식별자
     *
     * @noinspection PhpUnused
     */
    public function getDetailSetting(string $instanceId): Presentable
    {
        $editorConfig = $this->editorHandler->getConfig(
            $instanceId,
        );

        $uploadMaxSize = $this->iniSizeToMb(
            ini_get('upload_max_filesize'),
        );

        $postMaxSize = $this->iniSizeToMb(
            ini_get('post_max_size'),
        );

        return XePresenter::make('editor.detail', [
            'instanceId' => $instanceId,
            'config' => $editorConfig,
            'uploadMaxSize' => $uploadMaxSize,
            'postMaxSize' => $postMaxSize,
        ]);
    }

    /**
     * 개별 에디터 instance의 상세 설정을 저장한다.
     *
     * @param Request $request 요청 객체
     * @param string $instanceId 에디터 instance 식별자
     *
     * @noinspection PhpUnused
     */
    public function postDetailSetting(Request $request, string $instanceId): RedirectResponse
    {
        $fileSizeRules = $this->buildFileSizeRules(
            $request,
        );

        $this->validate($request, $fileSizeRules, [], [
            'height' => xe_trans('xe::editorHeight'),
            'fileMaxSize' => xe_trans('xe::maxFileSize'),
        ]);

        $editorConfigPayload = $this->buildEditorConfigPayload(
            request: $request,
            defaultUploadActive: null,
        );

        $this->editorHandler->setConfig(
            $instanceId,
            $editorConfigPayload,
        );

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * 개별 에디터 instance의 권한 설정 화면을 렌더링한다.
     *
     * @param string $instanceId 에디터 instance 식별자
     */
    public function getPermSetting(string $instanceId): Presentable
    {
        $editorPermissionKey = $this->editorHandler->getPermKey(
            $instanceId,
        );

        $permArgs = $this->getPermArguments($editorPermissionKey, [
            'html',
            'tool',
            'upload',
            'download',
        ]);

        return XePresenter::make('editor.perm', [
            'instanceId' => $instanceId,
            'permArgs' => $permArgs,
        ]);
    }

    /**
     * 개별 에디터 instance의 권한 설정을 저장한다.
     *
     * @param Request $request 요청 객체
     * @param string $instanceId 에디터 instance 식별자
     */
    public function postPermSetting(Request $request, string $instanceId): RedirectResponse
    {
        $editorPermissionKey = $this->editorHandler->getPermKey(
            $instanceId,
        );

        $this->permissionRegister($request, $editorPermissionKey, [
            'html',
            'tool',
            'upload',
            'download',
        ]);

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * 개별 에디터 instance의 도구 설정 화면을 렌더링한다.
     *
     * @param string $instanceId 에디터 instance 식별자
     */
    public function getToolSetting(string $instanceId): Presentable
    {
        $availableTools = $this->editorHandler->getToolAll();

        $config = $this->editorHandler->getConfig($instanceId);
        $activatedToolIds = $this->editorHandler->getTools($instanceId);

        // 인스턴스 전용 tool 설정이 비어 있으면 전역 또는 기본 tool 구성을 그대로 상속하는 상태다.
        $inherit = ! $config->getPure(name: 'tools');

        $toolItems = $this->buildToolItems(
            $availableTools,
            $activatedToolIds,
        );

        return XePresenter::make('editor.tool', [
            'instanceId' => $instanceId,
            'items' => $toolItems,
            'inherit' => $inherit,
        ]);
    }

    /**
     * 개별 에디터 instance의 도구 설정을 저장한다.
     *
     * @param Request $request 요청 객체
     * @param string $instanceId 에디터 instance 식별자
     */
    public function postToolSetting(Request $request, string $instanceId): RedirectResponse
    {
        $this->validate($request, [
            'inherit' => 'nullable|boolean',
            'tools' => 'array',
        ]);

        $inherit = $request->boolean('inherit');
        $tools = $request->input('tools', []);

        // 상속 모드면 인스턴스 전용 설정을 비우고, 아니면 현재 선택한 tool 목록을 명시적으로 저장한다.
        if ($inherit) {
            $this->editorHandler->unsetTools($instanceId);
        } else {
            $this->editorHandler->setTools($instanceId, $tools);
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * 전역 에디터 설정의 기본 상세 화면으로 이동시킨다.
     */
    public function redirectGlobalSetting(): RedirectResponse
    {
        return redirect()->route(
            'settings.editor.global.detail',
        );
    }

    /**
     * 전역 에디터 상세 설정 화면을 렌더링한다.
     */
    public function getGlobalDetailSetting(): Presentable
    {
        $editorGlobalConfig = $this->editorHandler->getGlobalConfig();

        $uploadMaxSize = $this->iniSizeToMb(
            ini_get('upload_max_filesize'),
        );

        $postMaxSize = $this->iniSizeToMb(
            ini_get('post_max_size'),
        );

        return XePresenter::make('editor.global.detail', [
            'config' => $editorGlobalConfig,
            'uploadMaxSize' => $uploadMaxSize,
            'postMaxSize' => $postMaxSize,
        ]);
    }

    /**
     * 전역 에디터 상세 설정을 저장한다.
     *
     * @param Request $request 요청 객체
     */
    public function postGlobalDetailSetting(Request $request): RedirectResponse
    {
        $fileSizeRules = $this->buildFileSizeRules(
            $request,
        );

        $globalDetailSettingRules = array_merge($fileSizeRules, [
            'height' => 'required|numeric',
            'fontSize' => 'required',
        ]);

        $this->validate($request, $globalDetailSettingRules, [], [
            'height' => xe_trans('xe::editorHeight'),
            'fileMaxSize' => xe_trans('xe::maxFileSize'),
        ]);

        $editorConfigPayload = $this->buildEditorConfigPayload(
            request: $request,
            defaultUploadActive: false,
        );

        $this->editorHandler->setGlobalConfig(
            $editorConfigPayload,
        );

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * 전역 에디터 권한 설정 화면을 렌더링한다.
     */
    public function getGlobalPermSetting(): Presentable
    {
        $editorPermissionKey = $this->editorHandler->getPermKey();

        $permissionArguments = $this->getPermArguments($editorPermissionKey, [
            'html',
            'tool',
            'upload',
            'download',
        ]);

        return XePresenter::make('editor.global.perm', [
            'permArgs' => $permissionArguments,
        ]);
    }

    /**
     * 전역 에디터 권한 설정을 저장한다.
     *
     * @param Request $request 요청 객체
     */
    public function postGlobalPermSetting(Request $request): RedirectResponse
    {
        $editorPermissionKey = $this->editorHandler->getPermKey();

        $this->permissionRegister($request, $editorPermissionKey, [
            'html',
            'tool',
            'upload',
            'download',
        ]);

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * 전역 에디터 도구 설정 화면을 렌더링한다.
     */
    public function getGlobalToolSetting(): Presentable
    {
        $availableTools = $this->editorHandler->getToolAll();
        $activatedToolIds = $this->editorHandler->getGlobalTools();

        $toolItems = $this->buildToolItems($availableTools, $activatedToolIds);

        return XePresenter::make('editor.global.tool', [
            'items' => $toolItems,
        ]);
    }

    /**
     * 전역 에디터 도구 설정을 저장한다.
     *
     * @param Request $request 요청 객체
     */
    public function postGlobalToolSetting(Request $request): RedirectResponse
    {
        $this->validate($request, [
            'tools' => 'array',
        ]);

        $tools = $request->input('tools', []);

        $this->editorHandler->setGlobalTools($tools);

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * 에디터 첨부 파일을 업로드하고 미디어 메타 정보를 함께 반환한다.
     *
     * @param Request $request 요청 객체
     * @param string $instanceId 에디터 instance 식별자
     *
     * @throws BindingResolutionException
     */
    public function fileUpload(Request $request, string $instanceId): Presentable
    {
        // 에디터 구현체에 따라 일반 파일 업로드와 이미지 업로드 필드 이름이 다를 수 있어 둘 다 허용한다.
        $uploadedFile = null;

        if ($request->file('file') !== null) {
            $uploadedFile = $request->file('file');
        } elseif ($request->file('image') !== null) {
            $uploadedFile = $request->file('image');
        }

        if ($uploadedFile === null) {
            throw new InvalidArgumentException;
        }

        $editor = $this->editorHandler->get($instanceId);
        $editorConfig = $editor->getConfig();

        $editorPermissionKey = $this->editorHandler->getPermKey($instanceId);
        $editorPermissionInstance = new PermissionInstance(
            $editorPermissionKey,
        );

        // 업로드 기능이 꺼져 있거나 권한이 없으면 파일 자체를 받지 않는다.
        $uploadActive = $editorConfig->get('uploadActive');

        if (! $uploadActive || Gate::denies('upload', $editorPermissionInstance)) {
            throw new AccessDeniedHttpException;
        }

        // Storage 공통 업로드 검증을 먼저 통과한 뒤 Editor 전용 크기/확장자 정책을 적용한다.
        Validator::make(
            ['file' => $uploadedFile],
            [
                'file' => [
                    StorageFileUploadRule::make(),
                    EditorFileUploadRule::make($editor),
                ],
            ],
        )->validate();

        // 업로드된 원본 파일을 먼저 저장한 뒤, 필요하면 미디어 메타 정보와 썸네일 세트를 응답에 덧붙인다.
        $storedFile = $this->storage->upload(
            $uploadedFile,
            EditorHandler::FILE_UPLOAD_PATH,
        );

        $media = null;
        $thumbnails = null;

        // 이미지/미디어 파일이면 에디터가 즉시 쓸 수 있는 썸네일 세트까지 함께 준비한다.
        if ($this->mediaManager->is($storedFile) === true) {
            $media = $this->mediaManager->make($storedFile);

            $thumbnails = $this->mediaManager->createThumbnails(
                media: $media,
                type: EditorHandler::THUMBNAIL_TYPE,
            );
        }

        return XePresenter::makeApi([
            'file' => $storedFile,
            'media' => $media,
            'thumbnails' => $thumbnails,
        ]);
    }

    /**
     * 이미지 첨부 파일의 썸네일 바이너리를 HTTP 응답으로 반환한다.
     *
     * @param string $instanceId 에디터 instance 식별자
     * @param string|null $id 파일 식별자
     *
     * @throws InvalidArgumentException
     *
     * @noinspection PhpUndefinedMethodInspection
     */
    public function fileSource(Request $request, string $instanceId, ?string $id = null): IlluminateResponse
    {
        $resolvedEditorFile = $this->resolveEditorFileOrFail(
            request: $request,
            id: $id,
        );

        $permissionKey = $this->editorHandler->getPermKey($instanceId);
        $editorPermissionInstance = new PermissionInstance($permissionKey);

        if (Gate::denies('download', $editorPermissionInstance)) {
            throw new AccessDeniedHttpException;
        }

        // 썸네일 소스 응답은 미디어로 판별되는 첨부 파일에 대해서만 허용한다.
        if ($this->mediaManager->is($resolvedEditorFile) !== true) {
            throw new NotFoundHttpException;
        }

        // 모바일 요청에는 더 작은 썸네일을, 그 외에는 기본 큰 썸네일을 내려 렌더링 비용을 줄인다.
        $dimension = $request->isMobileByAgent() === true ? 'M' : 'L';

        $media = $this->mediaManager->images()->getThumbnail(
            $this->mediaManager->make($resolvedEditorFile),
            EditorHandler::THUMBNAIL_TYPE,
            $dimension,
        );

        return response($media->getContent(), HttpFoundationResponse::HTTP_OK)->header(
            'Content-Type',
            $media->mime,
        );
    }

    /**
     * 에디터 첨부 파일을 다운로드 응답으로 반환한다.
     *
     * @param string $instanceId 에디터 instance 식별자
     * @param string|null $id 파일 식별자
     */
    public function fileDownload(Request $request, string $instanceId, ?string $id = null): BinaryFileResponse
    {
        $resolvedEditorFile = $this->resolveEditorFileOrFail(
            request: $request,
            id: $id,
        );

        $permissionKey = $this->editorHandler->getPermKey($instanceId);
        $editorPermissionInstance = new PermissionInstance($permissionKey);

        if (Gate::denies('download', $editorPermissionInstance)) {
            throw new AccessDeniedHttpException;
        }

        return $this->storage->download(
            $resolvedEditorFile,
        );
    }

    /**
     * 에디터 첨부 파일을 삭제하고 결과를 API 응답으로 반환한다.
     *
     * @param string $instanceId 에디터 instance 식별자
     * @param string|null $id 파일 식별자
     *
     * @noinspection PhpUnusedParameterInspection
     *
     * @throws Exception
     */
    public function fileDestroy(Request $request, string $instanceId, ?string $id = null): Presentable
    {
        $resolvedEditorFile = $this->resolveEditorFileOrFail(
            request: $request,
            id: $id,
        );

        /** @var User|Guest $currentUser */
        $currentUser = Auth::user();

        // 첨부 파일 삭제는 업로더 본인이나 관리자에게만 허용한다.
        if ($resolvedEditorFile->user_id !== $currentUser->getId() && ! $currentUser->isAdmin()) {
            throw new AccessDeniedHttpException;
        }

        try {
            $deleted = $this->storage->delete(
                $resolvedEditorFile,
            );
        } catch (Exception $exception) {
            // 디버그 모드에서는 삭제 실패 원인을 숨기지 않고 원본 예외를 그대로 다시 던진다.
            if (DebugConfig::isDebugEnabled()) {
                throw $exception;
            }

            $deleted = false;
        }

        return XePresenter::makeApi([
            'deleted' => $deleted,
        ]);
    }

    /**
     * 해시태그 자동완성 후보 목록을 API 응답으로 반환한다.
     *
     * @param Request $request 요청 객체
     */
    public function hashTag(Request $request, TagHandler $tagHandler): Presentable
    {
        $this->validate($request, [
            'string' => 'nullable|string',
            'instance_id' => 'sometimes|nullable|string',
        ]);

        $query = (string) $request->query('string', '');

        $instanceId = $request->input('instance_id');
        $instanceId = $instanceId === '' ? null : $instanceId;

        if ($instanceId === null) {
            return XePresenter::makeApi([]);
        }

        $tags = $tagHandler->similar(
            string: $query,
            instanceId: $instanceId,
        );

        $suggestions = [];

        foreach ($tags as $tag) {
            $suggestions[] = [
                'id' => $tag->id,
                'word' => $tag->word,
            ];
        }

        return XePresenter::makeApi(
            $suggestions,
        );
    }

    /**
     * 멘션 자동완성 후보 목록을 API 응답으로 반환한다.
     *
     * @noinspection PhpUndefinedMethodInspection
     */
    public function mention(Request $request, UserHandler $userHandler): Presentable
    {
        $this->validate($request, [
            'string' => 'nullable|string',
        ]);

        $string = (string) $request->query('string', '');

        // 멘션 자동완성은 prefix 검색 의도를 유지해야 하므로 LIKE wildcard 문자를 일반 문자로 escape 한다.
        $escapedLikeKeyword = str_replace(
            [
                '\\',
                '%',
                '_',
            ],
            [
                '\\\\',
                '\\%',
                '\\_',
            ],
            $string,
        );

        // `%`, `_` 같은 LIKE wildcard 입력이 검색 범위를 넓히지 않도록 prefix 검색 문자열을 escape 한다.
        $users = $userHandler->users()
            ->whereRaw(
                "display_name LIKE ? ESCAPE '\\\\'",
                [$escapedLikeKeyword.'%'],
            )
            ->get();

        $suggestions = [];

        // 멘션 자동완성 목록은 선택 후 바로 렌더링할 최소 사용자 정보만 응답에 담는다.
        foreach ($users as $user) {
            $suggestions[] = [
                'id' => $user->getId(),
                'displayName' => $user->getDisplayName(),
                'profileImage' => $user->profileImage,
            ];
        }

        return XePresenter::makeApi(
            $suggestions,
        );
    }

    /**
     * `php.ini` 용량 표기를 MB 단위 숫자로 변환한다.
     */
    protected function iniSizeToMb(false|string $originalSize): float
    {
        $quantity = trim((string) $originalSize);
        $size = (float) $quantity;

        return match (strtoupper(substr($quantity, -1))) {
            'K' => $size / 1_024,
            'M' => $size,
            'G' => $size * 1_024,
            'T' => $size * 1_024 * 1_024,
            default => $size / (1_024 * 1_024),
        };
    }

    /**
     * 라우트 파라미터와 쿼리 파라미터를 함께 해석해 에디터 첨부 파일을 조회하고, 없으면 즉시 실패시킨다.
     *
     * @noinspection PhpUndefinedMethodInspection
     */
    private function resolveEditorFileOrFail(Request $request, $id = null)
    {
        // 라우트 파라미터 이름과 메서드 인자 이름을 맞춰 외부 계약은 그대로 두고,
        // 내부에서는 resolve helper가 실제 파일 식별자 의미를 정리한다.
        $fileId = $this->resolveEditorFileId($request, $id);

        if (! is_string($fileId) || blank($fileId)) {
            throw new NotFoundHttpException;
        }

        $fileModel = $this->storage->find(
            $fileId,
        );

        if ($fileModel === null) {
            throw new NotFoundHttpException;
        }

        return $fileModel;
    }

    /**
     * 라우트 파라미터와 기존 뷰에서 사용하던 fileId 쿼리 파라미터를 동일하게 파일 식별자로 해석한다.
     */
    private function resolveEditorFileId(Request $request, $id = null)
    {
        if (filled($id)) {
            return $id;
        }

        return $request->input('fileId');
    }

    /**
     * 에디터 업로드 설정이 PHP ini 한계를 넘지 않도록 검증 규칙을 조립한다.
     *
     * @return array<string, string>
     */
    private function buildFileSizeRules(Request $request): array
    {
        $fileMaxSize = $this->positiveLimit($request->input('fileMaxSize'));
        $attachMaxSize = $this->positiveLimit($request->input('attachMaxSize'));

        // PHP의 무제한 설정은 제외하고, 총 첨부 한도가 PHP 한도를 완화하지 않도록 한다.
        $limits = array_filter([
            $this->iniSizeToMb(ini_get('upload_max_filesize')),
            $this->iniSizeToMb(ini_get('post_max_size')),
            $attachMaxSize,
        ], static fn (?float $limit): bool => $limit > 0);

        return [
            'fileMaxSize' => 'nullable|numeric|min:1'.($limits ? '|max:'.min($limits) : ''),
            'attachMaxSize' => 'nullable|numeric|min:'.max(1, $fileMaxSize ?? 1),
        ];
    }

    /**
     * 활성/비활성 툴 목록을 설정 화면이 기대하는 payload로 정렬한다.
     *
     * @param array<string, class-string> $tools
     * @param array<int, string> $toolIds
     * @return array<string, array{
     *     class: int|string,
     *     activated: bool
     * }>
     *
     * @noinspection PhpLoopCanBeConvertedToArrayMapInspection
     */
    private function buildToolItems(array $tools, array $toolIds): array
    {
        $selectedToolMap = array_flip($toolIds);

        $selectedTools = array_intersect_key($tools, $selectedToolMap);
        $selectedTools = array_merge($selectedToolMap, $selectedTools);

        $unselectedTools = array_diff_key($tools, $selectedToolMap);

        $toolItems = [];

        // 활성 툴은 저장된 순서를 유지해 먼저 배치하고, 나머지 툴은 비활성 상태로 뒤에 이어 붙인다.
        foreach ($selectedTools as $key => $item) {
            $toolItems[$key] = [
                'class' => $item,
                'activated' => true,
            ];
        }

        foreach ($unselectedTools as $key => $item) {
            $toolItems[$key] = [
                'class' => $item,
                'activated' => false,
            ];
        }

        return $toolItems;
    }

    /**
     * 인스턴스/전역 설정 저장이 공유하는 에디터 config payload를 조립한다.
     *
     * `uploadActive`는 요청에 값이 없을 때 대체할 기본 상태다.
     * 인스턴스 설정에서는 `null`을 넘겨 "이 인스턴스에서는 별도 설정 없음" 의미를 유지하고,
     * 전역 설정에서는 `false`를 넘겨 명시적인 on/off 값으로 저장한다.
     *
     * @return array<string, mixed>
     */
    private function buildEditorConfigPayload(Request $request, ?bool $defaultUploadActive): array
    {
        $height = $request->input('height');
        $fontSize = $request->input('fontSize');
        $fontFamily = $request->input('fontFamily');
        $stylesheet = $request->input('stylesheet');

        $fileMaxSize = $this->storedLimit(
            $request->input('fileMaxSize'),
        );

        $attachMaxSize = $this->storedLimit(
            $request->input('attachMaxSize'),
        );

        $extensions = $request->input('extensions');

        $uploadActive = $request->has('uploadActive')
            ? $request->boolean('uploadActive')
            : $defaultUploadActive;

        return [
            'height' => $height,
            'fontSize' => $fontSize,
            'fontFamily' => blank($fontFamily) ? null : (string) $fontFamily,
            'stylesheet' => $stylesheet,
            'uploadActive' => $uploadActive,
            'fileMaxSize' => $fileMaxSize,
            'attachMaxSize' => $attachMaxSize,
            'extensions' => blank($extensions) ? null : strtolower((string) $extensions),
        ];
    }

    /**
     * 설정 저장 시 빈 값이나 0 이하 값은 상위 설정을 따르도록 null로 정리한다.
     */
    private function storedLimit(mixed $value): ?string
    {
        $limit = $this->positiveLimit($value);

        return $limit !== null ? (string) $value : null;
    }

    /**
     * 용량 제한으로 사용할 수 있는 0보다 큰 숫자만 반환한다.
     */
    private function positiveLimit(mixed $value): ?float
    {
        if (blank($value) || ! is_numeric($value)) {
            return null;
        }

        $limit = (float) $value;

        return $limit > 0.0 ? $limit : null;
    }
}
