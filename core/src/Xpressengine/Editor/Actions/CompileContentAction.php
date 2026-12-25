<?php

/**
 * Class CompileContentAction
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

use Xpressengine\Editor\Constructs\AbstractTool;
use Xpressengine\Editor\EditorFactory;
use Xpressengine\Editor\Values\EditorToolAttribute;
use Xpressengine\Editor\Values\EditorToolPayload;

/**
 * Class CompileContentAction
 *
 * Compiles editor content and delegates remaining tool payloads.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class CompileContentAction
{
    private const string TOOL_SELECTOR_ATTRIBUTE = 'xe-tool-id';

    public function __construct(
        private EditorFactory $editorFactory,
    ) {
    }

    public function compile(string $editorId, string $instanceId, string $content, bool $htmlable = false): string
    {
        $editor = $this->editorFactory->makeEditor(
            $editorId,
            $instanceId,
        );

        return $this->compileTools(
            $instanceId,
            $editor->compile($content, $htmlable),
        );
    }

    private function compileTools(string $instanceId, string $content): string
    {
        $toolMarkupPattern = EditorToolPayload::buildPattern(
            selectorAttribute: self::TOOL_SELECTOR_ATTRIBUTE,
        );

        $compiledContent = preg_replace_callback(
            pattern: $toolMarkupPattern,
            callback: fn (array $match): string => $this->compileMatchedToolMarkup(
                $instanceId,
                $match,
            ),
            subject: $content,
        );

        return $compiledContent ?? $content;
    }

    private function compileMatchedToolMarkup(string $instanceId, array $match): string
    {
        return $this->compileToolMarkup(
            $instanceId,
            EditorToolPayload::fromPregMatch(
                match: $match,
                selectorAttribute: self::TOOL_SELECTOR_ATTRIBUTE,
            ),
        );
    }

    private function compileToolMarkup(string $instanceId, EditorToolPayload $editorToolPayload): string
    {
        $toolAttributesByName = [];

        foreach (EditorToolAttribute::collectFromAttributeSource($editorToolPayload->attributeSource) as $editorToolAttribute) {
            $toolAttributesByName[$editorToolAttribute->name] = $editorToolAttribute->value;
        }

        if (! isset($toolAttributesByName[self::TOOL_SELECTOR_ATTRIBUTE])) {
            return $editorToolPayload->markup;
        }

        $editorTool = $this->editorFactory->makeTool(
            $toolAttributesByName[self::TOOL_SELECTOR_ATTRIBUTE],
            $instanceId,
        );

        if ($editorTool instanceof AbstractTool) {
            return $editorTool->compile($editorToolPayload->markup);
        }

        return '';
    }
}
