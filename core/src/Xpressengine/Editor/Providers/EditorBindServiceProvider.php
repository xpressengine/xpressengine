<?php

/**
 * Class EditorBindServiceProvider
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use UnexpectedValueException;
use Xpressengine\Editor\Actions\CompileContentAction;
use Xpressengine\Editor\Actions\RenderEditorAction;
use Xpressengine\Editor\Actions\ResolveAttachedFilesAction;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\EditorFactory;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Editor\Factories\EditorGrantFactory;
use Xpressengine\Editor\Stores\DefaultEditorStore;
use Xpressengine\Editor\Stores\EditorComponentStore;
use Xpressengine\Editor\Stores\EditorConfigStore;
use Xpressengine\Editor\Stores\EditorPermissionStore;
use Xpressengine\Media\Models\Media;
use Xpressengine\Permission\PermissionHandler;

/**
 * Class EditorBindServiceProvider
 *
 * Registers the shared editor graph and its public runtime callbacks.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorBindServiceProvider extends ServiceProvider
{
    private const string EDITOR_ALIAS = 'xe.editor';

    private const string EDITOR_INTERCEPTION_NAME = 'XeEditor';

    private const string DEFAULT_EDITOR_CONFIG_KEY = 'xe.editor.default';

    public function register(): void
    {
        $this->registerDefaultEditorStore();
        $this->registerEditorPermissionStore();
        $this->registerEditorHandler();
    }

    public function boot(): void
    {
        $this->configureEditorRuntimeCallbacks();
    }

    private function registerDefaultEditorStore(): void
    {
        $this->app->singleton(
            abstract: DefaultEditorStore::class,
            concrete: function (Application $application): DefaultEditorStore {
                $defaultEditorStore = new DefaultEditorStore();

                $defaultEditorId = $application->make('config')->get(
                    key: self::DEFAULT_EDITOR_CONFIG_KEY,
                );

                if (! is_string($defaultEditorId)) {
                    throw new UnexpectedValueException(
                        message: 'Default editor id must be a string.',
                    );
                }

                $defaultEditorStore->setEditorId($defaultEditorId);

                return $defaultEditorStore;
            },
        );
    }

    private function registerEditorHandler(): void
    {
        $this->app->singleton(
            abstract: EditorHandler::class,
            concrete: fn (Application $application): EditorHandler => $this->createEditorHandler($application),
        );

        $this->app->alias(EditorHandler::class, self::EDITOR_ALIAS);
    }

    private function createEditorHandler(Application $application): EditorHandler
    {
        $editorHandlerClass = $application->make('xe.interception')->proxy(
            EditorHandler::class,
            self::EDITOR_INTERCEPTION_NAME,
        );

        /** @var EditorHandler $editorHandler */
        $editorHandler = new $editorHandlerClass(
            $application->make(EditorComponentStore::class),
            $application->make(EditorConfigStore::class),
            $application->make(DefaultEditorStore::class),
            $application->make(EditorPermissionStore::class),
            $application->make(EditorFactory::class),
            $application->make(CompileContentAction::class),
            $application->make(RenderEditorAction::class),
            $application->make(ResolveAttachedFilesAction::class),
        );

        return $editorHandler;
    }

    private function registerEditorPermissionStore(): void
    {
        $this->app->singleton(
            abstract: EditorPermissionStore::class,
            concrete: static fn (Application $application): EditorPermissionStore => new EditorPermissionStore(
                $application->make(PermissionHandler::class),
                $application->make(EditorGrantFactory::class),
                $application->make(EditorConfigStore::class),
            ),
        );
    }

    private function configureEditorRuntimeCallbacks(): void
    {
        AbstractEditor::setImageResolver(
            fn (array $ids): iterable => $this->resolveEditorImages($ids),
        );

        AbstractEditor::setPrivilegedDeterminer(
            fn (): bool => $this->app->make('auth')->user()?->isManager() ?? false,
        );
    }

    private function resolveEditorImages(array $ids): iterable
    {
        if ($ids === []) {
            return collect();
        }

        $dimension = $this->app->make('request')->isMobile() ? 'M' : 'L';

        $fileClass = $this->app->make('xe.storage')->getModel();
        $files = $fileClass::whereIn('id', $ids)->get();

        $imageHandler = $this->app->make('xe.media')->getHandler(
            Media::TYPE_IMAGE,
        );

        $images = [];

        foreach ($files as $file) {
            /** @var Media $media */
            $media = $this->app->make('xe.media')->make($file);

            if ($this->shouldUseOriginalGif($media)) {
                $images[] = $media;

                continue;
            }

            $images[] = $imageHandler->getThumbnail(
                $media,
                EditorHandler::THUMBNAIL_TYPE,
                $dimension,
            );
        }

        return $images;
    }

    private function shouldUseOriginalGif(Media $media): bool
    {
        return (bool) $this->app->make('config')->get('xe.editor.gif_origin') && $media->mime === 'image/gif';
    }
}
