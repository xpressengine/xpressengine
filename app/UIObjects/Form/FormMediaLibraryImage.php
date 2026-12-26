<?php

/**
 * Class FormMediaLibraryImage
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
use App\UIObjects\Contracts\NormalizesValue;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Str;
use Throwable;
use Traversable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Storage\Models\File;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormMediaLibraryImage
 *
 * 미디어 라이브러리에서 이미지를 선택하고 업로드하는 UI 컴포넌트입니다.
 * 파일 목록을 화면에서 사용할 수 있는 형태로 정규화해 뷰에 전달합니다.
 *
 * @phpstan-type MediaLibraryImageFilePayload array{
 *      file_id: string,
 *     mime: string,
 *     preview: string
 * }
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormMediaLibraryImage extends AbstractUIObject implements NormalizesValue
{
    /**
     * width/height 기본값
     */
    private const int DEFAULT_IMAGE_SIZE = 10_000;

    /**
     * 업로드 파일 수 제한
     */
    private int|string|null $limit = null;

    /**
     * 입력 필드 이름
     */
    private ?string $name = null;

    /**
     * 허용할 파일 타입
     */
    private ?string $accept = null;

    /**
     * 파일 값의 타겟 필드
     */
    private ?string $valueTarget = null;

    /**
     * 이미지 너비
     */
    private int|string $width = self::DEFAULT_IMAGE_SIZE;

    /**
     * 이미지 높이
     */
    private int|string $height = self::DEFAULT_IMAGE_SIZE;

    /**
     * 렌더링 모드
     */
    private ?string $renderMode = null;

    /**
     * 필드명
     */
    private ?string $field = null;

    /**
     * 필수 여부
     */
    private bool $required = false;

    /**
     * 브라우저 업로드 사용 여부
     */
    private bool $browser = false;

    /**
     * 파일 목록
     *
     * @var array<int, MediaLibraryImageFilePayload>|null
     */
    private ?array $files = null;

    /**
     * 파일 라벨
     */
    private ?string $fileLabel = null;

    /**
     * 컴포넌트 ID
     */
    protected static string $id = 'uiobject/xpressengine@formMedialibraryImage';

    /**
     * 뷰 이름
     */
    protected string $view = 'uiobjects.form.formMedialibraryImage';

    /**
     * 로드할 CSS 파일 목록.
     *
     * @var string[]
     */
    protected array $cssFiles = [
        'assets/core/uiobject/form/medialibrary-image.css',
        'assets/vendor/jQuery-File-Upload/css/jquery.fileupload.css',
        'assets/vendor/jQuery-File-Upload/css/jquery.fileupload-ui.css',
    ];

    /**
     * 로드할 JS 파일 목록.
     *
     * @var string[]
     */
    protected array $jsFiles = [
        'assets/vendor/jQuery-File-Upload/js/vendor/jquery.ui.widget.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.iframe-transport.js',
        'assets/vendor/jQuery-File-Upload/js/jquery.fileupload.js',
        'assets/core/uiobject/form/medialibrary-image.js',
    ];

    /**
     * 렌더링된 뷰에서 노출할 라우트 목록.
     *
     * @var string[]
     */
    protected array $exposeRouteNames = [
        'media_library.index',
        'media_library.drop',
        'media_library.get_folder',
        'media_library.store_folder',
        'media_library.update_folder',
        'media_library.move_folder',
        'media_library.get_file',
        'media_library.update_file',
        'media_library.modify_file',
        'media_library.move_file',
        'media_library.upload',
        'media_library.download_file',
    ];

    /**
     * 원본 인자를 저장하고, 렌더에 필요한 property를 미리 정규화한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        parent::__construct($args);

        $this->initializeProperties($args);
    }

    /**
     * 전달된 인자로 미디어 라이브러리 이미지 UIObject 인스턴스를 생성한다.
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

        // 등록된 UIObject id가 기대한 구현체가 아니면 파일 정규화와 렌더링 계약을 보장할 수 없다.
        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    /**
     * 객체의 렌더링 결과를 반환한다.
     *
     * @throws Throwable
     */
    public function render(): string
    {
        $this->loadAssets();

        $resolvedArguments = $this->resolveArguments();
        $seq = $this->seq();

        $viewData = [
            'args' => $resolvedArguments,
            'seq' => $seq,
        ];

        $this->template = view(
            view: $this->view,
            data: $viewData,
        )->render();

        return parent::render();
    }

    /**
     * 현재 객체가 실제로 사용할 정규화된 파일 payload를 반환한다.
     *
     * @return array<int, MediaLibraryImageFilePayload>|null
     *
     * @noinspection PhpUnused
     */
    public function toNormalizeValue(): ?array
    {
        return $this->files;
    }

    /**
     * 클라이언트 위젯이 필요한 자산과 라우트를 노출한다.
     */
    protected function loadAssets(): void
    {
        foreach ($this->exposeRouteNames as $routeName) {
            expose_route($routeName);
        }

        if (request()->ajax()) {
            XeFrontend::js($this->jsFiles)->loadAsync();
            XeFrontend::css($this->cssFiles)->loadAsync();

            return;
        }

        XeFrontend::js($this->jsFiles)
            ->appendTo(location: 'head')
            ->load();

        XeFrontend::css($this->cssFiles)->load();
    }

    /**
     * 렌더 시 사용할 값을 원본 인자에서 property로 초기화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $this->limit = Arr::get($args, key: 'limit');

        $this->name = $this->initializeName(
            (string) Arr::get($args, key: 'name', default: 'image'),
            $this->limit,
        );

        $this->valueTarget = Arr::get(
            $args,
            key: 'valueTarget',
            default: 'file_id',
        );

        $this->width = Arr::get(
            $args,
            key: 'width',
            default: self::DEFAULT_IMAGE_SIZE,
        );

        $this->height = Arr::get(
            $args,
            key: 'height',
            default: self::DEFAULT_IMAGE_SIZE,
        );

        $this->accept = Arr::get($args, key: 'accept');
        $this->renderMode = Arr::get($args, key: 'renderMode');
        $this->field = Arr::get($args, key: 'field');

        $this->required = (bool) Arr::get(
            $args,
            key: 'required',
            default: false,
        );

        $this->browser = (bool) Arr::get(
            $args,
            key: 'browser',
            default: false,
        );

        $this->fileLabel = $this->resolveFileLabel($args);
        $this->files = $this->resolveFiles($args);
    }

    /**
     * 기본값과 파일 payload를 정규화해 뷰 인자를 만든다.
     *
     * @return array<string, mixed>
     */
    private function resolveArguments(): array
    {
        $arguments = $this->arguments;

        return array_merge(
            $arguments,
            $this->resolvedArguments(),
        );
    }

    /**
     * property에 저장한 값을 뷰 인자 배열로 변환한다.
     *
     * @return array<string, mixed>
     */
    private function resolvedArguments(): array
    {
        return [
            'limit' => $this->limit,
            'name' => $this->name,
            'valueTarget' => $this->valueTarget,
            'width' => $this->width,
            'height' => $this->height,
            'accept' => $this->accept,
            'renderMode' => $this->renderMode,
            'field' => $this->field,
            'required' => $this->required,
            'browser' => $this->browser,
            'files' => $this->files,
            'fileLabel' => $this->fileLabel,
        ];
    }

    /**
     * 파일 개수 제한에 맞게 입력 name을 정규화한다.
     */
    private function initializeName(string $name, $limit): string
    {
        if ((int) $limit === 1) {
            return Str::replaceLast(
                search: '[]',
                replace: '',
                subject: $name,
            );
        }

        // 멀티 업로드(limit > 1)에서는 name이 배열 바인딩 형식인지 보장하기 위해 없으면 `[]`를 추가한다.
        if (Str::is('*[]', $name) === false) {
            return $name.'[]';
        }

        return $name;
    }

    /**
     * 파일 라벨을 fileLabel, fieldLabel, label 순서로 해석한다.
     *
     * @param array<string, mixed> $args
     */
    private function resolveFileLabel(array $args): ?string
    {
        // 화면 라벨은 더 구체적인 key부터 순서대로 확인하고, 첫 번째 유효한 문자열을 사용한다.
        foreach ([
            'fileLabel',
            'fieldLabel',
            'label',
        ] as $key) {
            $label = Arr::get($args, key: $key);

            if (is_string($label) && $label !== '') {
                return $label;
            }
        }

        return null;
    }

    /**
     * 위젯이 사용할 미리보기 payload로 files 또는 value를 정규화한다.
     *
     * @param array<string, mixed> $args
     *
     * @return array<int, MediaLibraryImageFilePayload>|null
     */
    private function resolveFiles(array $args): ?array
    {
        $inputFiles = $this->extractInputFiles($args);

        if ($inputFiles === []) {
            return null;
        }

        $resolvedFileModels = $this->resolveFileModels(
            files: $inputFiles,
        );

        // 각 입력 파일을 UI용 배열로 변환하고, 유효한 항목만 다시 모은다.
        $resolvedFiles = collect($inputFiles)
            ->map(function ($file) use ($resolvedFileModels) {
                return $this->resolveFile($file, $resolvedFileModels);
            })
            ->filter()
            ->values()
            ->all();

        return $resolvedFiles === [] ? null : $resolvedFiles;
    }

    /**
     * files가 비어 있지 않으면 value보다 우선해서 사용한다.
     *
     * @param array<string, mixed> $args
     *
     * @return array<array-key, mixed>
     */
    private function extractInputFiles(array $args): array
    {
        // files를 우선하고, 비어 있으면 value를 fallback으로 사용한다.
        foreach ([
            'files',
            'value',
        ] as $key) {
            $input = Arr::get($args, key: $key);

            if (filled($input)) {
                return $this->normalizeInputFiles($input);
            }
        }

        return [];
    }

    /**
     * 다양한 입력 형태를 파일 배열로 정규화한다.
     *
     * @return array<array-key, mixed>
     */
    private function normalizeInputFiles(mixed $files): array
    {
        if ($files instanceof BaseCollection) {
            return $files->all();
        }

        if ($files instanceof Traversable) {
            return iterator_to_array($files);
        }

        if (is_array($files)) {
            $singleFileInfo = $this->extractFileInfo($files);

            if ($singleFileInfo !== null) {
                return [$singleFileInfo];
            }

            return $files;
        }

        return Arr::wrap($files);
    }

    /**
     * 배열 형태의 파일 정보를 문자열 타입으로 정규화한다.
     *
     * @param array<string, mixed> $fileInfo
     *
     * @return MediaLibraryImageFilePayload|null
     */
    private function extractFileInfo(array $fileInfo): ?array
    {
        $extractedFileInfo = Arr::only($fileInfo, [
            'file_id',
            'mime',
            'preview',
        ]);

        // UI 렌더링에 필요한 핵심 필드가 하나라도 비어 있으면 유효한 파일 정보로 취급하지 않는다.
        if (
            filled(value: $extractedFileInfo['file_id'] ?? null) === false
            || filled(value: $extractedFileInfo['mime'] ?? null) === false
            || filled(value: $extractedFileInfo['preview'] ?? null) === false
        ) {
            return null;
        }

        return array_map(
            callback: static fn ($value): string => (string) $value,
            array: $extractedFileInfo,
        );
    }

    /**
     * 파일 모델 목록을 조회 가능한 컬렉션으로 정리한다.
     *
     * @param array<int, mixed> $files
     */
    private function resolveFileModels(array $files): EloquentCollection
    {
        $resolvedFileModels = new EloquentCollection;

        $fileModels = array_filter($files, static function ($file) {
            return $file instanceof File;
        });

        if ($fileModels !== []) {
            $resolvedFileModels->push(
                ...$fileModels,
            );
        }

        $fileModelKeys = array_filter(
            array: $files,
            callback: static function ($file) {
                return is_string($file) || is_int($file);
            },
        );

        if ($fileModelKeys !== []) {
            $resolvedFileModels->push(
                ...File::Query()->findMany($fileModelKeys)->all(),
            );
        }

        return $resolvedFileModels->unique();
    }

    /**
     * 단일 파일 데이터를 UI용 배열로 변환한다.
     *
     * @param array<string, mixed>|string|int|File $file
     *
     * @return MediaLibraryImageFilePayload|null
     *
     * @throws Throwable
     */
    private function resolveFile(mixed $file, EloquentCollection $fileModels): ?array
    {
        if ($file instanceof File) {
            return $this->transformFileInfo($file);
        }

        if (is_array($file)) {
            return $this->extractFileInfo($file);
        }

        /** @var File|null $fileModel */
        $fileModel = $fileModels->find($file);

        if ($fileModel === null) {
            return null;
        }

        return $this->transformFileInfo(
            $fileModel,
        );
    }

    /**
     * 파일 모델을 UI 미리보기 payload로 변환한다.
     *
     * 해석 규칙:
     * - 이미지가 아닌 파일에는 미디어 라이브러리의 기본 파일 아이콘을 사용한다.
     * - 미디어 모델을 생성해 이미지로 해석되면 preview를 원본 미디어 URL로 교체한다.
     * - 미디어 해석 실패 시에도 기본 preview를 유지해 렌더링은 중단하지 않는다.
     *
     * 반환 payload:
     * - `file_id`: 모델 PK 문자열
     * - `mime`: 파일 MIME
     * - `preview`: 표시용 URL(기본 썸네일 또는 원본 이미지 URL)
     *
     * 목적:
     * - 파일 카드가 항상 `file_id/mime/preview` 형태로 렌더링될 수 있도록 보장한다.
     *
     * @return MediaLibraryImageFilePayload
     *
     * @throws Throwable
     */
    private function transformFileInfo(File $fileModel): array
    {
        $mime = (string) $fileModel->getAttribute(
            key: 'mime',
        );

        $filePreviewUrl = null;

        try {
            $media = XeMedia::getFileType($fileModel) === Media::TYPE_IMAGE ? XeMedia::make($fileModel) : null;

            if ($media instanceof Image) {
                $filePreviewUrl = $media->url();
            }
        } catch (Throwable $throwable) {
            if (DebugConfig::isDebugEnabled()) {
                throw $throwable;
            }

        }

        return [
            'file_id' => (string) $fileModel->getKey(),
            'mime' => $mime,
            'preview' => $filePreviewUrl ?? asset('assets/core/media_library/img/icon-file.png'),
        ];
    }
}
