<?php

/**
 * Class PluginDetailsTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginDetailsTest extends TestCase
{
    public function test_category_failure_keeps_store_listing(): void
    {
        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->andReturn((object) [
                'items' => (object) [
                    'data' => [
                        (object) [
                            'plugin_id' => 'example',
                            'title' => 'Example',
                            'icon' => 'https://example.invalid/icon.png',
                            'author' => 'Example author',
                            'price' => 0,
                            'downloadeds' => 12,
                        ],
                    ],
                    'total' => 1,
                    'per_page' => 10,
                    'current_page' => 1,
                ],
            ]);
        $provider->shouldReceive('getPluginCategories')
            ->once()
            ->with('extension')
            ->andThrow(new TransferException('site_token=private-value'));

        $this->withoutMiddleware();

        $this->getJson(route('settings.extension.install', [], false))
            ->assertOk()
            ->assertJsonPath('extensions.data.0.plugin_id', 'example')
            ->assertJsonPath('extensionCategories', [])
            ->assertJsonPath('storeError', null)
            ->assertDontSee('private-value');
    }

    public function test_incomplete_page_shows_error_not_no_results(): void
    {
        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->andReturn((object) [
                'items' => (object) [
                    'data' => [
                        (object) ['plugin_id' => 'board'],
                    ],
                    'total' => 1,
                    'per_page' => 6,
                    'current_page' => 1,
                ],
            ]);
        $provider->shouldNotReceive('getPluginCategories');

        $this->withoutMiddleware()
            ->getJson(route('settings.extension.install', [], false))
            ->assertOk()
            ->assertJsonPath('extensions.data', [])
            ->assertJsonPath('storeError', xe_trans('xe::failToLoadStorePlugins'));
    }

    public function test_listing_errors_hide_transport_details(): void
    {
        $secret = 'store-listing-fixture-token';
        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->andThrow(new TransferException('site_token='.$secret));
        $provider->shouldNotReceive('getPluginCategories');

        $this->withoutMiddleware();

        $this->getJson(route('settings.extension.install', [], false))
            ->assertOk()
            ->assertJsonPath('extensions.data', [])
            ->assertJsonPath('extensionCategories', [])
            ->assertJsonPath('storeError', xe_trans('xe::failToLoadStorePlugins'))
            ->assertDontSee($secret, false);
    }

    public function test_missing_plugin_returns_404_before_sync(): void
    {
        $handler = $this->mock(PluginHandler::class);
        $handler->shouldReceive('getAllPlugins')
            ->once()
            ->with(true);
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
