<?php

/**
 * Class Textarea
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Components
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Components;

use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Consts\EditorAsset;

/**
 * Class Textarea
 *
 * Built-in textarea implementation shared with the legacy public component.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Components
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Textarea extends AbstractEditor
{
    protected static string $id = 'editor/xpressengine@textarea';

    protected static array $componentInfo = [
        'name' => 'Textarea',
    ];

    public function getName(): string
    {
        return 'XEtextarea';
    }

    public function htmlable(): bool
    {
        return false;
    }

    public function render(): string
    {
        $this->frontend->js(files: EditorAsset::RUNTIME_SCRIPT_PATH)->load();

        return parent::render();
    }

    protected function compileBody(string $content): string
    {
        return $content;
    }
}
