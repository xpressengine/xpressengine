<?php

/**
 * Class RenderEditorAction
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Actions;

use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\EditorFactory;
use Xpressengine\Editor\Values\RenderContext;

/**
 * Class RenderEditorAction
 *
 * Connects rendering context to an editor and delegates HTML generation.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class RenderEditorAction
{
    public function __construct(
        private EditorFactory $editorFactory,
        private ResolveAttachedFilesAction $resolveAttachedFilesAction,
    ) {
    }

    public function render(string $editorId, string $instanceId, RenderContext $renderContext): string
    {
        $editor = $this->editorFactory->makeEditor(
            $editorId,
            $instanceId,
        );

        return $this->renderEditor(
            $editor,
            $renderContext,
        );
    }

    private function renderEditor(AbstractEditor $editor, RenderContext $renderContext): string
    {
        $editor->setArguments(
            $renderContext->arguments,
        );

        if ($renderContext->hasTarget()) {
            $attachedFiles = $this->resolveAttachedFilesAction->resolve(
                $renderContext->targetId,
                $editor->getInstanceId(),
            );

            $editor->setFiles(
                $attachedFiles,
            );
        }

        if ($renderContext->hasCover()) {
            $editor->setCover($renderContext->coverId);
        }

        return $editor->render();
    }
}
