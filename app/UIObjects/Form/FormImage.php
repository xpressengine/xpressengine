<?php

/**
 * Class FormImage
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
use App\Facades\XeMedia;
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
 * Class FormImage
 *
 * 이미지 업로드 입력과 기존 이미지 미리보기/삭제 UI를 렌더링하는 Form UIObject다.
 *
 * - image/value 인자에서 현재 이미지 표시 상태를 해석한다.
 * - 업로드 위젯 옵션과 자산 로딩 규칙을 정리해 뷰에 전달한다.
 * - Form 정규화 계약이 필요할 때 현재 이미지 payload를 `toNormalizeValue()`로 제공한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormImage extends AbstractUIObject implements NormalizesValue
{
    /**
     * preview 너비/높이 기본값이다.
     */
    private const int DEFAULT_IMAGE_BOUNDARY = 10_000;

    /**
     * 미리보기 박스의 기본 크기(px)다. previewWidth/previewHeight 인자로 바꿀 수 있다.
     */
    private const int DEFAULT_PREVIEW_SIZE = 80;

    /**
     * 기존 이미지 인자를 읽을 때 사용하는 내부 key다.
     */
    private const string IMAGE_KEY = 'image';

    /**
     * 기존 value payload를 읽을 때 사용하는 내부 key다.
     */
    private const string VALUE_KEY = 'value';

    /**
     * 별도 name 인자가 없을 때 사용하는 기본 입력 이름이다.
     */
    private const string DEFAULT_INPUT_NAME = 'image';

    /**
     * 삭제 요청 시 서버에 전달하는 marker 값이다.
     */
    private const string DELETE_FILE_MARKER = '__delete_file__';

    /**
     * ajax 업로드 모드의 기본 업로드 엔드포인트다.
     */
    private const string DEFAULT_URL = '/media_library/file';

    /**
     * UIObject 레지스트리에서 FormImage 구현체를 식별하는 공개 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formImage';

    /**
     * FormImage 뷰 이름이다.
     */
    protected string $view = 'uiobjects.form.formImage';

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
     * preview 최대 너비다.
     */
    private int $width = self::DEFAULT_IMAGE_BOUNDARY;

    /**
     * preview 최대 높이다.
     */
    private int $height = self::DEFAULT_IMAGE_BOUNDARY;

    /**
     * 업로드 최대 크기다.
     */
    private int $maxFileSize = 5_000_000;

    /**
     * 업로드 요청을 즉시 서버로 보내는 ajax 모드 사용 여부다.
     */
    private bool $shouldUseAjax = false;

    /**
     * 기존 value payload 원본이다.
     */
    private mixed $value = null;

    /**
     * 기존 이미지 경로다.
     */
    private ?string $imagePath = null;

    /**
     * 기존 이미지와 연결된 파일 모델이다.
     */
    private ?File $file = null;

    /**
     * Form 정규화 계약에 맞는 이미지 payload다.
     */
    private mixed $normalizedValue = null;

    /**
     * ajax 업로드 모드에서 제출 시 서버에 전달할 file id다.
     */
    private ?string $hiddenFileId = null;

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
     * 전달된 인자로 FormImage UIObject 인스턴스를 생성한다.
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

        $viewData = [
            'args' => $this->resolveArguments(),
            'seq' => $this->seq(),
        ];

        $this->template = view($this->view, $viewData)->render();

        return parent::render();
    }

    /**
     * 현재 field가 실제로 사용할 정규화된 이미지 payload를 반환한다.
     */
    public function toNormalizeValue(): mixed
    {
        return $this->normalizedValue;
    }

    /**
     * 업로드 UI에 필요한 자산을 요청 방식에 맞춰 로드한다.
     */
    protected function loadAssets(): void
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

        $this->width = (int) Arr::get(
            $args,
            key: 'width',
            default: self::DEFAULT_IMAGE_BOUNDARY,
        );

        $this->height = (int) Arr::get(
            $args,
            key: 'height',
            default: self::DEFAULT_IMAGE_BOUNDARY,
        );

        $this->maxFileSize = (int) Arr::get(
            $args,
            key: 'maxSize',
            default: $this->maxFileSize,
        );

        $this->file = $this->resolveFileModel($args);
        $this->imagePath = $this->resolveImagePath($args);
        $this->normalizedValue = $this->resolveNormalizedValue();
        $this->hiddenFileId = $this->resolveHiddenFileId();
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
        $label = Arr::get($this->arguments, key: 'label');
        $description = Arr::get($this->arguments, key: 'description');

        $inputName = Arr::get(
            $this->arguments,
            key: 'name',
            default: self::DEFAULT_INPUT_NAME,
        );

        return [
            'label' => $label,
            'description' => $description,
            'name' => $inputName,
            'width' => $this->width,
            'height' => $this->height,
            'maxSize' => $this->maxFileSize,
            'previewWidth' => (int) Arr::get(
                $this->arguments,
                key: 'previewWidth',
                default: self::DEFAULT_PREVIEW_SIZE,
            ),
            'previewHeight' => (int) Arr::get(
                $this->arguments,
                key: 'previewHeight',
                default: self::DEFAULT_PREVIEW_SIZE,
            ),
            'image' => $this->imagePath,
            'imagePath' => $this->imagePath,
            'hasExistingImage' => $this->imagePath !== null,
            'hiddenFileId' => $this->hiddenFileId,
            'isAjaxEnabled' => $this->shouldUseAjax,
            'keepsValue' => (bool) Arr::get($this->arguments, key: 'keepValue', default: false),
            'classic' => (bool) ($this->arguments['classic'] ?? false),
            'uploadUrl' => $this->shouldUseAjax ? self::DEFAULT_URL : null,
            'deleteFileMarker' => self::DELETE_FILE_MARKER,
            self::VALUE_KEY => $this->value,
        ];
    }

    /**
     * value payload와 image 인자를 우선순위대로 해석해 기존 이미지 경로를 찾는다.
     *
     * @param array<string, mixed> $args
     */
    private function resolveFileModel(array $args): ?File
    {
        $imageCandidate = Arr::get($args, key: self::IMAGE_KEY);

        if ($imageCandidate instanceof File) {
            return $imageCandidate;
        }

        if ($this->value instanceof File) {
            return $this->value;
        }

        // value가 배열이면 id를, 아니면 값 자체를 id 후보로 해석한다.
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
     * value payload와 image 인자를 우선순위대로 해석해 기존 이미지 경로를 찾는다.
     *
     * @param array<string, mixed> $args
     */
    private function resolveImagePath(array $args): ?string
    {
        // File의 path는 미리보기 URL이 아니라 파일명이 빠진 저장 디렉터리다.
        $imagePath = $this->value instanceof File ? null : Arr::get($this->value, key: 'path');

        if (is_string($imagePath) && $imagePath !== '') {
            return $imagePath;
        }

        if ($this->file instanceof File) {
            return XeMedia::is($this->file)
                ? XeMedia::make($this->file)->url()
                : $this->file->url();
        }

        $image = Arr::get($args, key: self::IMAGE_KEY);

        if (! is_string($image) || $image === '') {
            return null;
        }

        return $image;
    }

    /**
     * 이미지 value를 폼 정규화 계약에 맞는 payload로 정규화한다.
     *
     * 해석 규칙:
     * - 배열 payload:
     *   - 기존 구조를 유지한다.
     *   - `file`이 있으면 `id/filename/url`을 보강한다.
     *   - `imagePath`가 있으면 `path/url`을 보강한다.
     * - 배열이 아닌 값 + imagePath 존재:
     *   - 최소한 `path`를 포함한 payload를 생성한다.
     *   - `file`이 있으면 `id/filename/url`을 채운다.
     *   - `file`이 없으면 `filename`/`url`을 `imagePath` 기준으로 채운다.
     * - 기타 값:
     *   - 원본 value를 그대로 반환한다.
     *
     * 목적:
     * - 렌더링과 저장에서 필요한 최소 키를 안정적으로 보장한다.
     *
     * @noinspection DuplicatedCode
     */
    private function resolveNormalizedValue(): mixed
    {
        // 값이 배열이면 기존 payload를 유지하고 파일/이미지 메타(id/filename/url/path) 누락분만 보강한다.
        if (is_array($this->value)) {
            $normalizedValue = $this->value;

            if ($this->file instanceof File) {
                $normalizedValue['id'] = $normalizedValue['id'] ?? (string) $this->file->getKey();
                $normalizedValue['filename'] = $normalizedValue['filename'] ?? $this->file->clientname;
                $normalizedValue['url'] = $normalizedValue['url'] ?? $this->file->url();
            }

            if ($this->imagePath !== null) {
                $normalizedValue['path'] = $normalizedValue['path'] ?? $this->imagePath;
                $normalizedValue['url'] = $normalizedValue['url'] ?? asset($this->imagePath);
            }

            return $normalizedValue;
        }

        if ($this->imagePath === null) {
            return $this->value;
        }

        // imagePath가 있을 때는 기본 payload를 path 기반으로 구성하고, File 정보가 있으면 파일 메타를 우선 채운다.
        $normalizedValue = [
            'path' => $this->imagePath,
        ];

        // 문자열 ID 등 배열이 아닌 값과 File 객체가 존재할 때는 파일 메타 중심 payload로 구성한다.
        if ($this->file instanceof File) {
            $normalizedValue['id'] = (string) $this->file->getKey();
            $normalizedValue['filename'] = $this->file->clientname;
            $normalizedValue['url'] = $this->file->url();

            return $normalizedValue;
        }

        $normalizedValue['filename'] = basename($this->imagePath);
        $normalizedValue['url'] = asset($this->imagePath);

        return $normalizedValue;

    }

    /**
     * 현재 정규화 payload에서 ajax hidden input으로 넘길 file id를 해석한다.
     */
    private function resolveHiddenFileId(): ?string
    {
        // 정규화 payload가 배열이면 id를 꺼내고, 그렇지 않으면 값 자체를 id 후보로 사용한다.
        $fileId = $this->normalizedValue;

        if (is_array($this->normalizedValue) && array_key_exists('id', $this->normalizedValue)) {
            $fileId = $this->normalizedValue['id'];
        }

        if (is_string($fileId) || is_int($fileId)) {
            return (string) $fileId;
        }

        return null;
    }
}
