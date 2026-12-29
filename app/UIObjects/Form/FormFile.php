<?php

/**
 * Class FormFile
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Form;

use App\Facades\XeFrontend;
use App\Facades\XeStorage;
use App\UIObjects\Contracts\NormalizesValue;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Arr;
use Throwable;
use Xpressengine\Storage\Models\File;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormFile
 *
 * 업로드 파일 입력과 기존 파일 미리보기/삭제 UI를 렌더링하는 Form UIObject다.
 *
 * - file/value 인자에서 현재 파일 상태를 해석한다.
 * - 업로드 옵션과 자산 로딩 규칙을 정리해 뷰에 전달한다.
 * - Form 정규화 계약이 필요할 때 기존 파일 payload를 `toNormalizeValue()`로 제공한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormFile extends AbstractUIObject implements NormalizesValue
{
    /**
     * 업로드 URL을 명시적으로 써야 하는 ajax 업로드 모드의 기본 엔드포인트다.
     */
    private const string DEFAULT_URL = '/media_library/file';

    /**
     * FormFile 뷰 이름이다.
     */
    private const string VIEW_NAME = 'uiobjects.form.formFile';

    /**
     * fileUploadOptions 인자를 읽을 때 사용하는 내부 key다.
     */
    private const string FILE_UPLOAD_OPTIONS_KEY = 'fileuploadOptions';

    /**
     * 허용 확장자 목록을 읽을 때 사용하는 내부 key다.
     */
    private const string ACCEPT_TYPES_KEY = 'types';

    /**
     * 기존 파일 인자를 읽을 때 사용하는 내부 key다.
     */
    private const string FILE_KEY = 'file';

    /**
     * 기존 value payload를 읽을 때 사용하는 내부 key다.
     */
    private const string VALUE_KEY = 'value';

    /**
     * 별도 name 인자가 없을 때 사용하는 기본 입력 이름이다.
     */
    private const string DEFAULT_INPUT_NAME = 'filebox';

    /**
     * 삭제 요청 시 서버에 전달하는 marker 값이다.
     */
    private const string DELETE_FILE_MARKER = '__delete_file__';

    /**
     * 표시용 preview 너비 기본값이다.
     */
    private const int DEFAULT_PREVIEW_WIDTH = 420;

    /**
     * 표시용 preview 높이 기본값이다.
     */
    private const int DEFAULT_PREVIEW_HEIGHT = 240;

    /**
     * UIObject 레지스트리에서 FormFile 구현체를 식별하는 공개 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formFile';

    /**
     * 로드할 JS 파일 목록이다.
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
     * 로드할 CSS 파일 목록이다.
     *
     * @var string[]
     */
    protected array $cssFiles = [
        'assets/core/uiobject/form/file.css',
    ];

    /**
     * 업로드 플러그인에 전달할 최종 옵션이다.
     *
     * @var array<string, mixed>
     */
    private array $uploadOptions = [];

    /**
     * 업로드 요청을 즉시 서버로 보내는 ajax 모드 사용 여부다.
     */
    private bool $shouldUseAjax = false;

    /**
     * 하나의 field에서 여러 파일을 처리할 수 있는지 여부다.
     */
    private bool $allowsMultipleFiles = false;

    /**
     * preview 최대 너비다.
     */
    private int $width = self::DEFAULT_PREVIEW_WIDTH;

    /**
     * preview 최대 높이다.
     */
    private int $height = self::DEFAULT_PREVIEW_HEIGHT;

    /**
     * 기존 파일 모델이다.
     */
    private ?File $file = null;

    /**
     * 기존 value payload 원본이다.
     */
    private mixed $value = null;

    /**
     * 화면에 표시할 파일명이다.
     */
    private ?string $fileName = null;

    /**
     * 기존 파일이 이미지일 때 미리보기로 표시할 URL이다.
     */
    private ?string $previewUrl = null;

    /**
     * ajax 업로드 모드에서 제출 시 서버에 전달할 기존/신규 file id 목록이다.
     *
     * @var array<int, string>
     */
    private array $hiddenFileIds = [];

    /**
     * Form 정규화 계약에 따라 반환할 payload다.
     */
    private mixed $normalizedValue = null;

    /**
     * 허용할 확장자 목록이다.
     *
     * @var array<int, string>
     */
    private array $acceptFileTypes = [];

    /**
     * 별도 옵션이 없을 때 사용하는 기본 업로드 옵션이다.
     *
     * @var array<string, mixed>
     */
    private array $defaultUploadOptions = [
        'previewMaxWidth' => self::DEFAULT_PREVIEW_WIDTH,
        'previewMaxHeight' => self::DEFAULT_PREVIEW_HEIGHT,
        'previewCrop' => false,
        'autoUpload' => false,
        'acceptFileTypes' => '(\\.|\\/)(.*)$',
        'maxFileSize' => 5_000_000,
        'replaceFileInput' => false,
        'disableImageResize' => true,
        'imageCrop' => false,
        'imageMaxWidth' => 480,
        'imageMaxHeight' => 240,
    ];

    /**
     * 원본 인자를 저장하고, 렌더와 정규화에 필요한 상태를 미리 준비한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        parent::__construct($args);

        $this->initializeProperties($args);
    }

    /**
     * 전달된 인자로 FormFile UIObject 인스턴스를 생성한다.
     *
     * @param array<string, mixed> $arguments
     *
     * @throws BindingResolutionException
     * @throws UnexpectedUIObjectException
     */
    public static function make(array $arguments): self
    {
        /** @var UIObjectHandler $uiObjectHandler */
        $uiObjectHandler = app(UIObjectHandler::class);

        $uiObject = $uiObjectHandler->create(
            self::$id,
            $arguments,
        );

        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    /**
     * 준비된 상태를 바탕으로 뷰를 렌더링한다.
     *
     * @throws Throwable
     */
    public function render(): string
    {
        $this->loadAssets();

        $this->template = view(
            view: self::VIEW_NAME,
            data: [
                'args' => $this->resolveArguments(),
                'seq' => $this->seq(),
            ],
        )->render();

        return parent::render();
    }

    /**
     * 현재 field가 실제로 사용할 정규화된 value payload를 반환한다.
     */
    public function toNormalizeValue(): mixed
    {
        return $this->normalizedValue;
    }

    /**
     * 원본 인자에서 렌더와 정규화에 필요한 상태를 초기화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $this->value = Arr::get($args, key: self::VALUE_KEY);

        $this->shouldUseAjax = (bool) Arr::get(
            $args,
            key: 'ajax',
            default: false,
        );

        $this->allowsMultipleFiles = $this->resolveAllowsMultipleFiles($args);

        $this->width = (int) Arr::get(
            $args,
            key: 'width',
            default: self::DEFAULT_PREVIEW_WIDTH,
        );

        $this->height = (int) Arr::get(
            $args,
            key: 'height',
            default: self::DEFAULT_PREVIEW_HEIGHT,
        );

        // 업로드 허용 확장자 타입을 정규화해 저장/클라이언트 검증에 사용할 후보 목록을 만든다.
        $this->acceptFileTypes = $this->resolveAcceptFileTypes(
            types: Arr::get(
                $args,
                key: self::ACCEPT_TYPES_KEY,
                default: [],
            ),
        );

        $this->file = $this->resolveFileModel($args);
        $this->fileName = $this->resolveDisplayedFileName();
        $this->previewUrl = $this->resolvePreviewUrl();

        $this->uploadOptions = $this->resolveUploadOptions(
            Arr::get($args, key: self::FILE_UPLOAD_OPTIONS_KEY, default: []),
        );

        $this->normalizedValue = $this->resolveNormalizedValue();
        $this->hiddenFileIds = $this->resolveHiddenFileIds();
    }

    /**
     * 업로드 UI에 필요한 자산을 요청 방식에 맞춰 로드한다.
     */
    private function loadAssets(): void
    {
        if (request()->ajax()) {
            XeFrontend::js($this->jsFiles)->loadAsync();
            XeFrontend::css($this->cssFiles)->loadAsync();

            return;
        }

        XeFrontend::js($this->jsFiles)->load();
        XeFrontend::css($this->cssFiles)->load();
    }

    /**
     * 원본 인자에 초기화된 상태를 합쳐 뷰 계약에 맞는 payload를 만든다.
     *
     * @return array<string, mixed>
     */
    private function resolveArguments(): array
    {
        return array_merge(
            $this->arguments,
            $this->resolvedArguments(),
        );
    }

    /**
     * 뷰에서 사용할 초기화 완료 상태를 배열로 변환한다.
     *
     * @return array<string, mixed>
     */
    private function resolvedArguments(): array
    {
        $inputName = $this->resolveInputName(
            stripArraySuffix: true,
        );

        $name = Arr::get(
            $this->arguments,
            key: 'name',
            default: self::DEFAULT_INPUT_NAME,
        );

        return [
            self::VALUE_KEY => $this->value,
            self::FILE_KEY => $this->fileName,
            self::FILE_UPLOAD_OPTIONS_KEY => $this->uploadOptions,

            'name' => $name,
            'inputBaseName' => $inputName,
            'fileName' => $this->fileName,
            'previewUrl' => $this->previewUrl,
            'previewWidth' => $this->width,
            'previewHeight' => $this->height,
            'accept' => $this->resolveAcceptAttribute(),

            'hiddenFileIds' => $this->hiddenFileIds,
            'isAjaxEnabled' => $this->shouldUseAjax,
            'allowsMultipleFiles' => $this->allowsMultipleFiles,
            'hasExistingFile' => $this->hasExistingFile(),

            'deleteFileMarker' => self::DELETE_FILE_MARKER,
            'label' => Arr::get($this->arguments, key: 'label'),
            'description' => Arr::get($this->arguments, key: 'description'),
        ];
    }

    /**
     * 기존 파일 id/value payload를 우선순위대로 해석해 실제 파일 모델을 찾는다.
     *
     * @param array<string, mixed> $args
     */
    private function resolveFileModel(array $args): ?File
    {
        $fileCandidate = Arr::get($args, key: self::FILE_KEY);

        if ($fileCandidate instanceof File) {
            return $fileCandidate;
        }

        if (is_string($fileCandidate) || is_int($fileCandidate)) {
            return XeStorage::find($fileCandidate);
        }

        if ($this->value instanceof File) {
            return $this->value;
        }

        // value가 배열이면 id 키를, 아니면 값 자체를 파일 id 후보로 해석한다.
        $valueFileId = $this->value;

        if (is_array($this->value) && array_key_exists('id', $this->value)) {
            $valueFileId = $this->value['id'];
        }

        if (
            (
                is_string($valueFileId)
                || is_int($valueFileId)
            )
            && $valueFileId !== ''
            && $valueFileId !== self::DELETE_FILE_MARKER
            && ! str_contains((string) $valueFileId, '/')
        ) {
            return XeStorage::find($valueFileId);
        }

        return null;
    }

    /**
     * 설정 화면에서 기존 파일을 표시할 파일명을 우선순위대로 해석한다.
     */
    private function resolveDisplayedFileName(): ?string
    {
        $fileName = Arr::get($this->value, key: 'filename');

        if (is_string($fileName) && $fileName !== '') {
            return $fileName;
        }

        if ($this->file instanceof File) {
            return $this->file->clientname;
        }

        return null;
    }

    /**
     * 허용 확장자 목록을 file input의 accept 속성 값으로 변환한다.
     */
    private function resolveAcceptAttribute(): ?string
    {
        if ($this->acceptFileTypes === []) {
            return null;
        }

        return implode(',', array_map(
            static fn (string $type): string => '.'.ltrim($type, '.'),
            $this->acceptFileTypes,
        ));
    }

    /**
     * 기존 파일이 이미지면 미리보기 URL을 해석한다.
     *
     * 저장된 value의 `path`(미디어 URL)를 우선 사용하고, 없으면 이미지 mime 파일의 URL을 사용한다.
     */
    private function resolvePreviewUrl(): ?string
    {
        $path = Arr::get($this->value, key: 'path');

        if (is_string($path) && $path !== '') {
            return $path;
        }

        if ($this->file instanceof File && str_starts_with((string) $this->file->mime, 'image/')) {
            return $this->file->url();
        }

        return null;
    }

    /**
     * 파일 value를 폼에서 사용 가능한 payload 형태로 정규화한다.
     *
     * 입력 형태별 처리 규칙:
     * - 배열 payload (`['id' => ..., 'filename' => ..., 'url' => ...]`)
     *   - 기존 값 구조를 우선 유지한다.
     *   - `id/filename/url` 일부가 비어 있으면 현재 파일 객체 값으로 보강한다.
     * - 파일 객체만 존재하고 배열이 아닌 경우
     *   - 단일 파일 payload를 새로 생성한다.
     * - 기타 값 (`null`/문자열/기타)인 경우
     *   - 기존 value를 그대로 유지한다.
     *
     * 목적:
     * - 값이 배열이어도 렌더링/저장에서 기대하는 key들을 보장한다.
     *
     * @noinspection DuplicatedCode
     */
    private function resolveNormalizedValue(): mixed
    {
        if (is_array($this->value) && array_is_list($this->value)) {
            return $this->resolveFileListValues($this->value);
        }

        // 값이 배열이면 기존 key 구조를 유지한 채 누락된 파일 메타(id/filename/url)만 보완해 반환한다.
        if (is_array($this->value)) {
            // 배열 value를 그대로 유지하면서 파일/이미지 컨텍스트가 있으면 누락 필드(id/filename/url/path)만 보완한다.
            $normalizedValue = $this->value;

            if ($this->file instanceof File) {
                $normalizedValue['id'] = $normalizedValue['id'] ?? (string) $this->file->getKey();
                $normalizedValue['filename'] = $normalizedValue['filename'] ?? $this->file->clientname;
                $normalizedValue['url'] = $normalizedValue['url'] ?? $this->file->url();
            }

            return $normalizedValue;
        }

        // 문자열 ID 등 배열이 아닌 값과 파일 객체만 있을 때는 파일 메타가 포함된 표준 payload로 구성한다.
        if ($this->file instanceof File) {
            return [
                'id' => (string) $this->file->getKey(),
                'filename' => $this->file->clientname,
                'url' => $this->file->url(),
            ];
        }

        return $this->value;
    }

    /**
     * 현재 value/file 상태에서 ajax hidden input으로 넘길 file id 목록을 정규화한다.
     *
     * @return array<int, string>
     */
    private function resolveHiddenFileIds(): array
    {
        $normalizedValue = $this->normalizedValue;

        // 다중 파일 value(list)일 때 각 항목에서 file id를 추출해 빈 값만 제거한 배열로 정규화한다.
        if (is_array($normalizedValue) && array_is_list($normalizedValue)) {
            return array_values(
                array_filter(
                    array_map(fn ($item) => $this->extractFileId($item), $normalizedValue),
                    static fn ($fileId) => is_string($fileId) && $fileId !== '',
                ),
            );
        }

        $fileId = $this->extractFileId(
            $normalizedValue,
        );

        return $fileId !== null ? [$fileId] : [];
    }

    /**
     * 명시적 multiple 또는 `name[]` 규칙이 있으면 복수 파일 처리로 본다.
     *
     * @param array<string, mixed> $args
     *
     * @noinspection PhpUnnecessaryBoolCastInspection
     */
    private function resolveAllowsMultipleFiles(array $args): bool
    {
        if ((bool) Arr::get($args, key: 'multiple', default: false)) {
            return true;
        }

        // multiple 옵션이 없으면 name이 배열 표기('[]')인지로 다중 업로드 여부를 판단한다.
        return str_ends_with(
            haystack: $this->resolveInputName($args),
            needle: '[]',
        );
    }

    /**
     * name 인자를 읽어 원본 입력 이름을 반환하고, 필요하면 `[]` suffix를 제거한다.
     *
     * @param array<string, mixed>|null $args
     */
    private function resolveInputName(?array $args = null, bool $stripArraySuffix = false): string
    {
        $inputName = (string) Arr::get(
            array: $args ?? $this->arguments,
            key: 'name',
            default: self::DEFAULT_INPUT_NAME,
        );

        // 배열 표기(name[]) 입력일 때 name만 반환하도록 끝의 []를 제거한다.
        if ($stripArraySuffix && str_ends_with($inputName, '[]')) {
            return substr($inputName, 0, -2);
        }

        return $inputName;
    }

    /**
     * value payload 또는 파일 식별자 값에서 file id를 문자열로 추출한다.
     */
    private function extractFileId(mixed $value): ?string
    {
        if (is_array($value) && filled($value['id'] ?? null)) {
            return (string) $value['id'];
        }

        if (is_string($value) || is_int($value)) {
            return (string) $value;
        }

        return null;
    }

    /**
     * `types` 인자를 파일 확장자 목록으로 정규화한다.
     *
     * @return array<int, string>
     */
    private function resolveAcceptFileTypes(mixed $types): array
    {
        $resolvedTypes = Arr::wrap($types);

        // 문자열만 허용하고 공백을 제거한 뒤, 빈 값은 걸러내어 유효한 확장자 목록만 반환한다.
        return array_values(
            array_filter(
                array_map(
                    static fn ($type) => is_string($type) ? trim($type) : null,
                    $resolvedTypes,
                ),
                static fn ($type) => is_string($type) && $type !== '',
            ),
        );
    }

    /**
     * 사용자 지정 업로드 옵션에 기본값과 width/height/types 규칙을 병합한다.
     *
     * @param array<string, mixed> $uploadOptions
     *
     * @return array<string, mixed>
     */
    private function resolveUploadOptions(array $uploadOptions): array
    {
        $resolvedUploadOptions = array_merge(
            $this->defaultUploadOptions,
            $uploadOptions,
        );

        Arr::set($resolvedUploadOptions, 'previewMaxWidth', $this->width);
        Arr::set($resolvedUploadOptions, 'previewMaxHeight', $this->height);

        // ajax 모드에서는 업로드 endpoint/자동 업로드/파라미터명에 ajax 전용 기본값을 강제 적용한다.
        if ($this->shouldUseAjax) {
            Arr::set($resolvedUploadOptions, 'url', self::DEFAULT_URL);
            Arr::set($resolvedUploadOptions, 'autoUpload', true);
            Arr::set($resolvedUploadOptions, 'paramName', self::FILE_KEY);
        }

        // 허용 확장자 목록이 있으면 클라이언트 업로드 필터 정규식으로 변환해 업로드 제한에 반영한다.
        if ($this->acceptFileTypes !== []) {
            Arr::set(
                $resolvedUploadOptions,
                'acceptFileTypes',
                '(\\.|\\/)('.implode('|', $this->acceptFileTypes).')$',
            );
        }

        return $resolvedUploadOptions;
    }

    /**
     * 설정 화면에서 기존 파일 표시/삭제 UI를 보여줄지 판단한다.
     */
    private function hasExistingFile(): bool
    {
        return $this->fileName !== null;
    }

    private function resolveFileListValues(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_array($value) && isset($value['id'], $value['filename'], $value['url'])) {
                continue;
            }

            $file = $value instanceof File ? $value : null;
            $fileId = $this->extractFileId($value);

            if (
                $file === null
                && $fileId !== null
                && $fileId !== ''
                && $fileId !== self::DELETE_FILE_MARKER
                && ! str_contains($fileId, '/')
            ) {
                $file = XeStorage::find($fileId);
            }

            if ($file !== null) {
                $metadata = is_array($value) ? $value : [];
                $metadata += [
                    'id' => (string) $file->getKey(),
                    'filename' => $file->clientname,
                    'url' => $file->url(),
                ];
                $values[$key] = $metadata;
            }
        }

        return $values;
    }
}
