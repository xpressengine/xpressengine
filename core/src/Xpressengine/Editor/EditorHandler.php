<?php

/**
 * Class EditorHandler
 *
 * @category    Editor
 * @package     Xpressengine\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

namespace Xpressengine\Editor;

use Illuminate\Contracts\Container\BindingResolutionException;
use JsonException;
use Spatie\Html\Exceptions\InvalidHtml;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Editor\Actions\CompileContentAction;
use Xpressengine\Editor\Actions\RenderEditorAction;
use Xpressengine\Editor\Actions\ResolveAttachedFilesAction;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Constructs\AbstractTool;
use Xpressengine\Editor\Exceptions\EditorNotFoundException;
use Xpressengine\Editor\Exceptions\InvalidEditorClassException;
use Xpressengine\Editor\Exceptions\InvalidEditorToolClassException;
use Xpressengine\Editor\Stores\DefaultEditorStore;
use Xpressengine\Editor\Stores\EditorComponentStore;
use Xpressengine\Editor\Stores\EditorConfigStore;
use Xpressengine\Editor\Stores\EditorPermissionStore;
use Xpressengine\Editor\Values\RenderContext;
use Xpressengine\Storage\Models\File;

/**
 * Coordinates editor selection, rendering and compilation through the shared services.
 *
 * @category    Editor
 * @package     Xpressengine\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EditorHandler
{
    public const string CONFIG_NAME = EditorConfigStore::CONFIG_KEY_PREFIX;

    public const string MAP_CONFIG_NAME = EditorConfigStore::SELECTED_EDITOR_CONFIG_KEY;

    public const string FILE_UPLOAD_PATH = 'public/editor';

    public const string THUMBNAIL_TYPE = 'spill';

    public function __construct(
        protected EditorComponentStore $editorComponentStore,
        protected EditorConfigStore $editorConfigStore,
        protected DefaultEditorStore $defaultEditorStore,
        protected EditorPermissionStore $editorPermissionStore,
        protected EditorFactory $editorFactory,
        protected CompileContentAction $compileContentAction,
        protected RenderEditorAction $renderEditorAction,
        protected ResolveAttachedFilesAction $resolveAttachedFilesAction,
    ) {
    }

    public function getAll(): array
    {
        return $this->editorComponentStore->resolveEditorClasses();
    }

    public function setDefaultEditorId(string $editorId): void
    {
        $this->defaultEditorStore->setEditorId($editorId);
    }

    public function updateDefaultEditorId(string $editorId): void
    {
        if (!$this->editorComponentStore->findEditorClass($editorId)) {
            throw new EditorNotFoundException;
        }

        $globalConfig = $this->getGlobalConfig();
        $globalConfig->set('id', $editorId);

        $this->setGlobalConfig($globalConfig->getPureAll());
        $this->setDefaultEditorId($editorId);
    }

    public function getDefaultEditorId(): string
    {
        $globalDefaultEditorId = $this->getGlobalConfig()->get('id');

        if (is_string($globalDefaultEditorId) && $globalDefaultEditorId !== '') {
            return $globalDefaultEditorId;
        }

        return $this->defaultEditorStore->getEditorId();
    }

    public function setInstance(string $instanceId, ?string $editorId): void
    {
        if ($editorId !== null && ! $this->editorComponentStore->findEditorClass($editorId)) {
            throw new EditorNotFoundException;
        }

        $this->editorConfigStore->persistSelectedEditorId(
            $instanceId,
            $editorId,
        );

        $this->editorPermissionStore->registerDefaultPermission(
            $instanceId,
        );
    }

    public function getEditorId(string $instanceId): ?string
    {
        return $this->editorConfigStore->findSelectedEditorId(
            $instanceId,
        );
    }

    public function get(string $instanceId): AbstractEditor
    {
        return $this->resolveEditor($instanceId);
    }

    public function render(string $instanceId, array|false $args, ?string $targetId = null, ?string $coverId = null): string
    {
        $editorId = $this->getEditorId($instanceId) ?: $this->getDefaultEditorId();

        return $this->renderEditorAction->render(
            $editorId,
            $instanceId,
            RenderContext::make($args, $targetId, $coverId),
        );
    }

    public function getToolAll(): array
    {
        return $this->editorComponentStore->resolveToolClasses();
    }

    /**
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    public function getTool(string $toolId, string $instanceId): ?AbstractTool
    {
        return $this->editorFactory->makeTool($toolId, $instanceId);
    }

    public function setTools(string $instanceId, array $tools): void
    {
        $this->editorConfigStore->persistInstanceActivatedTools(
            $instanceId,
            $tools,
        );
    }

    public function getTools(string $instanceId): array
    {
        return $this->editorConfigStore->resolveInstanceToolIds(
            $instanceId,
        );
    }

    public function unsetTools(string $instanceId): void
    {
        $this->editorConfigStore->clearInstanceToolIds(
            $instanceId,
        );
    }

    public function setGlobalTools(array $tools): void
    {
        $this->editorConfigStore->persistGlobalToolIds($tools);
    }

    public function getGlobalTools(): array
    {
        return $this->editorConfigStore->resolveGlobalToolIds();
    }

    public function compile(string $instanceId, string $content, bool $htmlable = false): string
    {
        $editorId = $this->getEditorId($instanceId) ?: $this->getDefaultEditorId();

        return $this->compileContentAction->compile(
            editorId: $editorId,
            instanceId: $instanceId,
            content: $content,
            htmlable: $htmlable,
        );
    }

    public function getFiles(string $targetId): array
    {
        return $this->resolveAttachedFilesAction->resolve(
            $targetId,
        );
    }

    public function setConfig(string $instanceId, array $data): ConfigEntity
    {
        return $this->editorConfigStore->persistInstanceConfig(
            $instanceId,
            $data,
        );
    }

    public function getConfig(string $instanceId): ConfigEntity
    {
        return $this->editorConfigStore->loadInstanceConfig(
            $instanceId,
        );
    }

    public function setGlobalConfig(array $data): ConfigEntity
    {
        return $this->editorConfigStore->persistGlobalConfig(
            $data,
        );
    }

    public function getGlobalConfig(): ConfigEntity
    {
        return $this->editorConfigStore->loadGlobalConfig();
    }

    public function getPermKey(?string $instanceId = null): string
    {
        return $this->getConfigKey($instanceId);
    }

    protected function getConfigKey(?string $instanceId = null): string
    {
        return $this->editorConfigStore->resolveConfigKey(
            $instanceId,
        );
    }

    /**
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    private function resolveEditor(string $instanceId): AbstractEditor
    {
        $editorId = $this->getEditorId($instanceId) ?: $this->getDefaultEditorId();

        return $this->editorFactory->makeEditor(
            $editorId,
            $instanceId,
        );
    }
}
