<?php

/**
 * Class ApplyEditorContentStyleListener
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Listeners
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Listeners;

use Spatie\Html\Elements\Element;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Events\EditorCompileEvent;
use Xpressengine\Editor\Values\FontFamily;
use Xpressengine\Editor\Values\FontSize;
use Xpressengine\Presenter\Html\FrontendHandler;

/**
 * Class ApplyEditorContentStyleListener
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Listeners
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ApplyEditorContentStyleListener
{
    public function __construct(
        private FrontendHandler $frontendHandler,
    ) {
    }

    public function handle(EditorCompileEvent $editorCompileEvent): void
    {
        $editor = $editorCompileEvent->editor;

        $htmlAlias = $this->htmlAlias($editor);
        $styleTag = $this->contentStyleTag($editor);

        if ($styleTag) {
            $this->loadHtml($htmlAlias, $styleTag);
        }
    }

    private function htmlAlias(AbstractEditor $editor): string
    {
        return 'xe.content.style.'.$editor->getInstanceId();
    }

    private function contentStyleTag(AbstractEditor $editor): ?string
    {
        $instanceId = $editor->getInstanceId();
        $contentStyle = $this->contentStyles($editor);

        if (blank($contentStyle)) {
            return null;
        }

        $selector = '.xe-content-'.$this->escapeCssIdentifier($instanceId);
        $cssDeclarations = implode('', $contentStyle);

        return Element::withTag('style')
            ->html($selector.' {'.$cssDeclarations.'}')
            ->toHtml();
    }

    private function contentStyles(AbstractEditor $editor): array
    {
        $contentStyles = [];

        $editorConfig = $editor->getConfig();

        $fontSize = FontSize::fromMixed(
            $editorConfig->get(name: 'fontSize'),
        );

        $fontFamily = FontFamily::fromMixed(
            $editorConfig->get(name: 'fontFamily'),
        );

        if ($fontSize instanceof FontSize) {
            $contentStyles[] = 'font-size: '.$fontSize.';';
        }

        if ($fontFamily instanceof FontFamily) {
            $contentStyles[] = 'font-family: '.$fontFamily.';';
        }

        return $contentStyles;
    }

    private function escapeCssIdentifier(string $identifier): string
    {
        // CSS 식별자로 안전한 영문/숫자/언더스코어/하이픈 외 문자는 역슬래시로 이스케이프한다.
        $escapedIdentifier = preg_replace_callback(
            '/[^a-zA-Z0-9_-]/u',
            static fn (array $match): string => '\\'.dechex(mb_ord($match[0], 'UTF-8')).' ',
            $identifier,
        );

        return $escapedIdentifier ?? '';
    }

    private function loadHtml(string $htmlAlias, string $styleTag): void
    {
        $this->frontendHandler->html($htmlAlias)
            ->content($styleTag)
            ->appendTo('head')
            ->load();
    }
}
