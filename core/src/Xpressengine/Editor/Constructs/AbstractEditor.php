<?php

/**
 * Class AbstractEditor
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpMultipleClassDeclarationsInspection, PhpMissingReturnTypeInspection */

declare(strict_types=1);

namespace Xpressengine\Editor\Constructs;

use App\Facades\XeLang;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Spatie\Html\Elements\A;
use Spatie\Html\Elements\Element;
use Spatie\Html\Elements\Img;
use Spatie\Html\Elements\Span;
use Spatie\Html\Elements\Textarea as HtmlTextarea;
use Symfony\Component\DomCrawler\Crawler;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Device\Concerns\DeviceSupport;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Editor\Events\EditorCompileEvent;
use Xpressengine\Editor\Events\EditorOptionBuilding;
use Xpressengine\Editor\Events\EditorOptionBuilt;
use Xpressengine\Editor\Events\EditorRendering;
use Xpressengine\Editor\Policies\EditorPolicy;
use Xpressengine\Permission\Instance as PermissionInstance;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\User\UserInterface;

/**
 * Class AbstractEditor
 *
 * Shared editor rendering, configuration and content compilation implementation.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractEditor implements ComponentInterface
{
    use ComponentTrait;
    use DeviceSupport;

    protected ?ConfigEntity $config = null;

    protected array $arguments = [];

    protected ?array $options = null;

    protected array $files = [];

    protected ?string $coverId = null;

    protected bool $scriptOnly = false;

    protected ?array $tools = null;

    protected static $imageResolver;

    protected static $privilegedDeterminer;

    private array $defaultArguments = [
        'content' => '',
        'cover' => false,
        'contentDomName' => 'content',
        'contentDomId' => 'xeContentEditor',
        'contentDomOptions' => [
            'class' => 'form-control',
        ],
    ];

    protected string $fileInputName = '_files';

    protected string $tagInputName = '_tags';

    protected string $mentionInputName = '_mentions';

    protected string $coverInputName = '_coverId';

    protected string $fileClassName = '__xe_file';

    protected string $imageClassName = '__xe_image';

    protected string $tagClassName = '__xe_hashtag';

    protected string $mentionClassName = '__xe_mention';

    protected string $fileIdentifierAttrName = 'data-id';

    protected string $imageIdentifierAttrName = 'data-id';

    protected string $mentionIdentifierAttrName = 'data-id';

    public function __construct(
        protected readonly EditorHandler $editors,
        protected readonly UrlGenerator $urls,
        protected readonly Gate $gate,
        protected readonly SkinHandler $skins,
        protected readonly Dispatcher $events,
        protected readonly FrontendHandler $frontend,
        protected readonly string $instanceId,
    ) {
    }

    abstract public function getName();

    abstract public function htmlable();

    public function render()
    {
        $this->events->dispatch(new EditorRendering($this));

        $this->loadTools();

        if ($this->scriptOnly) {
            return '';
        }

        return $this->getContentHtml().$this->getEditorScript($this->getOptions());
    }

    public function compile(string $content, bool $htmlable = false): string
    {
        $this->events->dispatch(
            new EditorCompileEvent($this),
        );

        $this->events->dispatch(
            'xe.editor.compile',
            $this,
        );

        if (! $htmlable) {
            $content = nl2br(e($content));
        }

        $content = $this->hashTag($content);
        $content = $this->mention($content);
        $content = $this->link($content);
        $content = $this->image($content);

        $compiledContent = sprintf(
            '<xe-content data-instance-id="%s" class="xe-content xe-content-%s">%s</xe-content>',
            e($this->getInstanceId()),
            e($this->getInstanceId()),
            $content,
        );

        return $this->compileBody(
            $compiledContent,
        );
    }

    public function setConfig(ConfigEntity $configEntity)
    {
        $this->config = $configEntity;

        return $this;
    }

    public function getConfig()
    {
        return $this->config;
    }

    public function setArguments(array|bool $arguments = [])
    {
        if ($arguments === false) {
            $this->arguments = [];
            $this->scriptOnly = true;

            return $this;
        }

        $this->arguments = $arguments;
        $this->scriptOnly = false;

        return $this;
    }

    public function getArguments()
    {
        return array_merge($this->defaultArguments, $this->arguments);
    }

    public function setFiles(array $files = []): void
    {
        $this->files = $files;
    }

    public function setCover(?string $coverId): void
    {
        $this->coverId = $coverId;
    }

    public function getCover()
    {
        return $this->coverId;
    }

    public function getOptions()
    {
        if (! $this->options) {
            $this->options = $this->buildOptions();
        }

        return $this->options;
    }

    public function getCustomOptions()
    {
        return [];
    }

    public function getActivateToolIds()
    {
        return $this->config->get('tools', []);
    }

    public function getTools()
    {
        if ($this->tools === null) {
            $this->tools = [];

            foreach ($this->getActivateToolIds() as $toolId) {
                $tool = $this->editors->getTool(
                    $toolId,
                    $this->instanceId,
                );

                if ($tool instanceof AbstractTool) {
                    $this->tools[] = $tool;
                }
            }
        }

        return $this->tools;
    }

    public static function setImageResolver(callable $resolver): void
    {
        static::$imageResolver = $resolver;
    }

    public static function resolveImage(array|string $ids = [])
    {
        $ids = is_array($ids) ? $ids : [$ids];

        if (! is_callable(static::$imageResolver)) {
            return [];
        }

        return call_user_func(static::$imageResolver, $ids);
    }

    public static function setPrivilegedDeterminer(callable $determiner): void
    {
        static::$privilegedDeterminer = $determiner;
    }

    public function isPrivileged()
    {
        if (! is_callable(static::$privilegedDeterminer)) {
            return false;
        }

        return (bool) call_user_func(static::$privilegedDeterminer, $this);
    }

    public function getInstanceId()
    {
        return $this->instanceId;
    }

    public static function getInstanceSettingURI(string $instanceId)
    {
        return null;
    }

    public function getFileInputName()
    {
        return $this->fileInputName;
    }

    public function getTagInputName()
    {
        return $this->tagInputName;
    }

    public function getMentionInputName()
    {
        return $this->mentionInputName;
    }

    public function getCoverInputName()
    {
        return $this->coverInputName;
    }

    public function getFileClassName()
    {
        return $this->fileClassName;
    }

    public function getImageClassName()
    {
        return $this->imageClassName;
    }

    public function getTagClassName()
    {
        return $this->tagClassName;
    }

    public function getMentionClassName()
    {
        return $this->mentionClassName;
    }

    public function getFileIdentifierAttrName()
    {
        return $this->fileIdentifierAttrName;
    }

    public function getImageIdentifierAttrName()
    {
        return $this->imageIdentifierAttrName;
    }

    public function getMentionIdentifierAttrName()
    {
        return $this->mentionIdentifierAttrName;
    }

    public function isOverUploadedFileMaxSize(int $fileSize): bool
    {
        $fileMaxSize = $this->uploadedFileMaxSize();

        if ($fileMaxSize <= 0.0) {
            return false;
        }

        return $fileMaxSize * 1_024 * 1_024 <= $fileSize;
    }

    public function uploadedFileMaxSize(): float
    {
        return $this->inheritedLimit('fileMaxSize') ?? 0.0;
    }

    public function extensions(): array
    {
        $value = $this->config?->get('extensions');

        if (! is_string($value) || $value === '') {
            return [];
        }

        $extensions = array_values(array_filter(
            array_map(
                static fn (string $extension): string => strtolower(trim($extension)),
                explode(',', $value),
            ),
            static fn (string $extension): bool => $extension !== '',
        ));

        return in_array('*', $extensions, true) ? ['*'] : $extensions;
    }

    public function isAllowedFileExtension(string $extension): bool
    {
        $allowedExtensions = $this->extensions();

        return in_array('*', $allowedExtensions, true)
            || in_array(strtolower($extension), $allowedExtensions, true);
    }

    public function fontFamily(): array
    {
        return $this->splitCsv(
            $this->config?->get('fontFamily'),
        );
    }

    abstract protected function compileBody(string $content);

    protected function buildOptions()
    {
        $this->events->dispatch(
            new EditorOptionBuilding($this),
        );

        $options = array_merge(
            $this->getStaticOption(),
            $this->getDynamicOption(),
        );

        $this->events->dispatch(
            new EditorOptionBuilt($this),
        );

        return $options;
    }

    protected function getStaticOption()
    {
        $fileRouteParameters = [
            'instanceId' => $this->instanceId,
        ];

        return [
            'fileUpload' => [
                'upload_url' => $this->urls->route('editor.file.upload', $fileRouteParameters),
                'source_url' => $this->urls->route('editor.file.source', $fileRouteParameters),
                'download_url' => $this->urls->route('editor.file.download', $fileRouteParameters),
                'destroy_url' => $this->urls->route('editor.file.destroy', $fileRouteParameters),
            ],
            'instanceId' => $this->instanceId,
            'suggestion' => [
                'hashtag_api' => $this->urls->route('editor.hashTag'),
                'mention_api' => $this->urls->route('editor.mention'),
            ],
            'names' => [
                'file' => [
                    'input' => $this->getFileInputName(),
                    'class' => $this->getFileClassName(),
                    'identifier' => $this->getFileIdentifierAttrName(),
                    'image' => [
                        'class' => $this->getImageClassName(),
                        'identifier' => $this->getImageIdentifierAttrName(),
                    ],
                ],
                'tag' => [
                    'input' => $this->getTagInputName(),
                    'class' => $this->getTagClassName(),
                ],
                'mention' => [
                    'input' => $this->getMentionInputName(),
                    'class' => $this->getMentionClassName(),
                    'identifier' => $this->getMentionIdentifierAttrName(),
                ],
                'cover' => [
                    'input' => $this->getCoverInputName(),
                ],
            ],
            'cover' => [
                'use' => true, // @FIXME
                'coverId' => $this->getCover(),
            ],
        ];
    }

    protected function getDynamicOption()
    {
        $dynamicOptions = array_merge($this->baseDynamicOptions(), [
            'fontFamily' => $this->fontFamily(),
            'extensions' => $this->extensions(),
            'perms' => $this->permissionOptions(),
            'stylesheet' => $this->stylesheetUrl(),
            'files' => $this->files,
        ]);

        return $this->addPrivilegedLimits(
            $this->resolveUploadActive($dynamicOptions),
        );
    }

    protected function getContentHtml()
    {
        $args = $this->getArguments();
        $attributes = [];

        foreach ($args['contentDomOptions'] as $name => $value) {
            // Spatie treats false as a present boolean attribute and emits names verbatim.
            if ($value === false || $value === null || ! preg_match(
                '/^[a-z_:][a-z0-9_.:-]*$/iD',
                (string) $name,
            )) {
                continue;
            }

            $attributes[$name] = is_array($value) ? implode(' ', $value) : $value;
        }

        return HtmlTextarea::create()
            ->name($args['contentDomName'])
            ->id($args['contentDomId'])
            ->attributes($attributes)
            ->placeholder($this->translateOrKey('xe::content'))
            ->style(['width' => '100%'])
            ->text($args['content'])
            ->toHtml();
    }

    protected function getEditorScript(array $options)
    {
        $editorName = $this->encodeEditorScriptValue(
            $this->getName(),
        );

        $contentDomId = $this->encodeEditorScriptValue(
            $this->getArguments()['contentDomId'],
        );

        $editorOptions = $this->encodeEditorScriptValue(
            $options,
        );

        $customOptions = $this->encodeEditorScriptValue(
            $this->getCustomOptions(),
        );

        $editorTools = $this->encodeEditorScriptValue(
            $this->getTools(),
        );

        $script = implode("\n", [
            'jQuery(function(jQueryInstance) {',
            '    XE.app("Editor").then(function (Editor) {',
            '        Editor.getEditor('.$editorName.').then(function(editor) {',
            '            editor.create('.$contentDomId.', '.$editorOptions.', '.$customOptions.', '.$editorTools.');',
            '        });',
            '    });',
            '});',
        ]);

        return Element::withTag('script')
            ->html($script)
            ->toHtml();
    }

    protected function hashTag($content)
    {
        $tags = $this->collectNodeData($content, selector: '.'.$this->getTagClassName());

        foreach ($tags as $tag) {
            $word = ltrim((string) $tag['text'], characters: '#');
            $content = str_replace($tag['html'], A::create()
                ->href('#'.rawurlencode($word))
                ->class($this->getTagClassName())->html(e('#'.$word))->toHtml(), $content);
        }

        return $content;
    }

    protected function mention($content)
    {
        $mentions = $this->collectNodeData(
            $content,
            selector: '.'.$this->getMentionClassName(),
            attributes: 'data-id',
        );

        foreach ($mentions as $mention) {
            $name = ltrim((string) $mention['text'], characters: '@');
            $content = str_replace($mention['html'], Span::create()
                ->attribute('role', 'button')->class($this->getMentionClassName())
                ->data('toggle', 'xeUserMenu')->data('user-id', $mention['data-id'])
                ->html(e('@'.$name))->toHtml(), $content);
        }

        return $content;
    }

    protected function link($content)
    {
        return $content;
    }

    protected function image($content)
    {
        $imageNodes = $this->imageNodes($content);

        $imagesByOriginKey = $this->imagesByOriginKey(
            array_column($imageNodes, column_key: 'data-id'),
        );

        foreach ($imageNodes as $imageNodeData) {
            $imageOriginKey = $imageNodeData['data-id'];

            if (! isset($imagesByOriginKey[$imageOriginKey])) {
                continue;
            }

            $content = $this->replaceImageMarkup(
                $content,
                $imageNodeData,
                $imagesByOriginKey[$imageOriginKey],
            );
        }

        return $content;
    }

    protected function loadTools()
    {
        foreach ($this->getTools() as $tool) {
            $tool->initAssets();
        }
    }

    private function baseDynamicOptions(): array
    {
        return array_except($this->config->all(), 'tools');
    }

    private function splitCsv(mixed $value): array
    {
        if (! is_string($value) || $value === '') {
            return [];
        }

        return array_map(trim(...), explode(',', $value));
    }

    private function permissionOptions(): array
    {
        $editorPermission = new PermissionInstance(
            $this->editors->getPermKey($this->instanceId),
        );

        /** @var UserInterface|null $authenticatedUser */
        $authenticatedUser = auth()->guard()->user();

        return [
            EditorPolicy::HTML => $this->gate->allows(EditorPolicy::HTML, $editorPermission),
            EditorPolicy::TOOL => $this->gate->allows(EditorPolicy::TOOL, $editorPermission),
            EditorPolicy::UPLOAD => $this->gate->allows(EditorPolicy::UPLOAD, $editorPermission),
            EditorPolicy::MEDIA_LIBRARY => $authenticatedUser?->isAdmin() ?? false,
        ];
    }

    private function stylesheetUrl(): ?string
    {
        $stylesheet = $this->config->get(
            'stylesheet',
        );

        return $stylesheet ? asset($stylesheet) : null;
    }

    private function resolveUploadActive(array $dynamicOptions): array
    {
        if ($dynamicOptions['uploadActive'] === true) {
            $dynamicOptions['uploadActive'] = (bool) ($dynamicOptions['perms'][EditorPolicy::UPLOAD] ?? false);
        }

        return $dynamicOptions;
    }

    private function addPrivilegedLimits(array $options): array
    {
        if (! $this->isPrivileged()) {
            return $options;
        }

        $options['fileMaxSize'] = $this->inheritedLimit('fileMaxSize');

        $options['attachMaxSize'] = $this->inheritedLimit('attachMaxSize');

        return $options;
    }

    private function inheritedLimit(string $key): ?float
    {
        $config = $this->config;

        while ($config instanceof ConfigEntity) {
            $limit = $this->positiveNumber(
                $config->getPure($key),
            );

            if ($limit !== null) {
                return $limit;
            }

            $config = $config->getParent();
        }

        return null;
    }

    private function positiveNumber(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $limit = (float) $value;

        return $limit > 0.0 ? $limit : null;
    }

    private function encodeEditorScriptValue(mixed $value): string
    {
        return json_encode(
            $value,
            flags: JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
        );
    }

    private function imageNodes(string $content): array
    {
        $selector = 'img.'.$this->getImageClassName();

        $preservedImageAttributes = [
            'data-id',
            'data-media-id',
            'style',
            'alt',
            'title',
            'width',
            'height',
        ];

        return $this->collectNodeData(
            $content,
            $selector,
            $preservedImageAttributes,
        );
    }

    private function imagesByOriginKey(array $imageOriginKeys): array
    {
        $imagesByOriginKey = [];

        foreach (static::resolveImage($imageOriginKeys) as $image) {
            $imagesByOriginKey[$image->getOriginKey()] = $image;
        }

        return $imagesByOriginKey;
    }

    private function replaceImageMarkup(string $content, array $imageNodeData, mixed $image): string
    {
        return str_replace(
            $this->imageMarkupVariants($imageNodeData['html']),
            $this->compiledImageMarkup($image, $imageNodeData),
            $content,
        );
    }

    private function imageMarkupVariants(string $imageHtml): array
    {
        $imageTagAttributes = trim($imageHtml, ' </>');

        return [
            '<'.$imageTagAttributes.'>',
            '<'.$imageTagAttributes.'/>',
            '<'.$imageTagAttributes.' >',
            '<'.$imageTagAttributes.' />',
        ];
    }

    private function compiledImageMarkup(mixed $image, array $data): string
    {
        return Img::create()
            ->src($image->url())
            ->class($this->getImageClassName())
            ->data('id', $data['data-id'])
            ->data('media-id', $data['data-media-id'])
            ->style($data['style'])
            ->alt($data['alt'])
            ->attribute('title', $data['title'])
            ->attribute('width', $data['width'])
            ->attribute('height', $data['height'])
            ->toHtml();
    }

    private function collectNodeData(string $content, string $selector, string|array $attributes = []): array
    {
        $attributes = is_array($attributes) ? $attributes : [$attributes];

        $crawler = new Crawler($content);

        return $crawler->filter($selector)->each(
            function ($node) use ($attributes): array {
                $dom = $node->getNode(0);

                $nodeData = [
                    'html' => $dom->ownerDocument->saveHTML($dom),
                    'inner' => $node->html(),
                    'text' => $node->text(),
                ];

                foreach ($attributes as $attribute) {
                    $nodeData[$attribute] = $node->attr($attribute);
                }

                return $nodeData;
            },
        );
    }

    private function translateOrKey(string $id): string
    {
        try {
            return (string) XeLang::get($id);
        } catch (Throwable $throwable) {
            if ($this->shouldExposeTranslationException()) {
                throw $throwable;
            }

            return $id;
        }
    }

    private function shouldExposeTranslationException(): bool
    {
        try {
            return DebugConfig::isDebugEnabled();
        } catch (Throwable) {
            return false;
        }
    }
}
