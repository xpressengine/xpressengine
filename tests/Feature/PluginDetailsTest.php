<?php

/**
 * Class PluginDetailsTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use GuzzleHttp\Exception\TransferException;
use Tests\TestCase;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class PluginDetailsTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class PluginDetailsTest extends TestCase
{
    public function testCategoryFailureDoesNotDiscardTheStoreListing(): void
    {
        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')->once()->andReturn((object) [
            'items' => (object) [
                'data' => [(object) ['plugin_id' => 'example']],
                'total' => 1,
                'per_page' => 10,
                'current_page' => 1,
            ],
        ]);
        $provider->shouldReceive('getPluginCategories')->once()->with('extension')
            ->andThrow(new TransferException('site_token=private-value'));

        $this->withoutMiddleware();

        $this->getJson(route('settings.extension.install', [], false))
            ->assertOk()
            ->assertJsonPath('extensions.data.0.plugin_id', 'example')
            ->assertJsonPath('extensionCategories', [])
            ->assertJsonPath('storeError', null)
            ->assertDontSee('private-value');
    }

    public function testMissingPluginDetailsReturn404BeforeProviderSynchronization(): void
    {
        $handler = $this->mock(PluginHandler::class);
        $handler->shouldReceive('getAllPlugins')->once()->with(true);
        $handler->shouldReceive('getPlugin')
            ->once()
            ->with('missing-plugin')
            ->andReturnNull();
        $provider = $this->mock(PluginProvider::class);
        $provider->shouldNotReceive('sync');

        $this->withoutMiddleware();

        $this->getJson(route('settings.plugins.show', ['pluginId' => 'missing-plugin'], false))
            ->assertNotFound();
    }
}
