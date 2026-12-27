<?php

/**
 * Class LoadEditorBundleListener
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

use Xpressengine\Editor\Consts\EditorAsset;
use Xpressengine\Presenter\Html\FrontendHandler;

/**
 * Class LoadEditorBundleListener
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Listeners
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class LoadEditorBundleListener
{
    public function __construct(
        private FrontendHandler $frontendHandler,
    ) {
    }

    public function handle(): void
    {
        $this->frontendHandler->js(EditorAsset::RUNTIME_SCRIPT_PATH)
            ->appendTo(location: 'body')
            // ->defer()
            ->load();
    }
}
