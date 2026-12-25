<?php

use Xpressengine\Seo\Renderers\BasicRenderer;
use Xpressengine\Seo\Renderers\BrowserTitleRenderer;
use Xpressengine\Seo\Renderers\OpenGraphRenderer;
use Xpressengine\Seo\Renderers\StructuredDataRenderer;
use Xpressengine\Seo\Renderers\TwitterCardRenderer;
use Xpressengine\Seo\Resolvers\PublicMetadataResolver;
use Xpressengine\Seo\Resolvers\SettingsMetadataResolver;

/**
 * This file defines seo.php.
 *
 * @category    Config
 * @package     Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

return [
    'resolvers' => [
        'contexts' => [
            'settings' => SettingsMetadataResolver::class,
            'user' => PublicMetadataResolver::class,
        ],
        'default' => PublicMetadataResolver::class,
    ],
    'renderers' => [
        BrowserTitleRenderer::class,
        BasicRenderer::class,
        OpenGraphRenderer::class,
        TwitterCardRenderer::class,
        StructuredDataRenderer::class,
    ],
];
