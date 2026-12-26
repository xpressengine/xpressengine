<?php

/**
 * Class PluginStoreIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use SensitiveParameterValue;
use Tests\Support\PluginSandboxTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

/**
 * Class PluginStoreIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginStoreIntegrationTest extends PluginSandboxTestCase
{
    #[DataProvider('legacyPluginEntryRoutes')]
    public function test_legacy_plugin_routes_redirect_to_store(string $route): void
    {
        $this->withoutMiddleware();

        $this->get(route($route, [], false))
            ->assertRedirect(route('settings.extension.install'));
    }

    public static function legacyPluginEntryRoutes(): iterable
    {
        yield 'plugin root' => ['settings.plugins'];
        yield 'installed plugins' => ['settings.plugins.installed'];
    }

    public function test_legacy_installer_route_renders_form(): void
    {
        $this->app->instance(PluginHandler::class, $this->handler);

        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->with(['collection' => 'extension'], 1, 6)
            ->andReturn($this->pluginStoreListing(1));

        $admin = new User;
        $admin->status = User::STATUS_ACTIVATED;
        $admin->id = 'plugin-installer-admin';
        $admin->rating = Rating::SUPER;
        $admin->display_name = 'Installer admin';
        $this->actingAs($admin);

        $this->get(route('settings.plugins.install.index', [], false))
            ->assertOk()
            ->assertSee('class="admin-wrap"', false)
            ->assertSee('id="xe-install-plugin"', false)
            ->assertSee('name="pluginId[]"', false)
            ->assertSee(route('settings.plugins.install'), false)
            ->assertSee('Marketplace contract fixture')
            ->assertSee('Unreleased marketplace fixture')
            ->assertSee('Store response schema fixture')
            ->assertSee('data-target="listing-fixture"', false)
            ->assertSee(route(
                'settings.plugins.install.items',
                [
                    'filter' => 'extension',
                    'page' => 2,
                ],
            ));
    }

    #[DataProvider('legacyPluginSearches')]
    public function test_legacy_search_keeps_query_and_partial_view(
        array $query,
        array $filters,
        ?string $filter,
    ): void {
        $config = app(ConfigManager::class)->get('plugin');
        $config->set('site_token', 'legacy-store-token');
        app(ConfigManager::class)->modify($config);

        $this->app->instance(PluginHandler::class, $this->handler);

        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->with(Mockery::capture($actualFilters), 2, 6)
            ->andReturn($this->pluginStoreListing(2));

        $this->withoutMiddleware();

        $response = $this->getJson(route(
            'settings.plugins.install.items',
            $query + ['page' => 2],
            false,
        ))
            ->assertOk()
            ->assertJsonPath('data.filter', $filter);

        $this->assertIsArray($actualFilters);
        $this->assertInstanceOf(SensitiveParameterValue::class, $actualFilters['site_token']);
        $this->assertSame('legacy-store-token', $actualFilters['site_token']->getValue());
        unset($actualFilters['site_token']);

        $this->assertSame($filters, $actualFilters);

        $this->assertStringContainsString('name="q"', $response->json('result'));
        $this->assertStringContainsString(
            'Marketplace contract fixture',
            $response->json('result'),
        );
        $this->assertStringContainsString(
            'Unreleased marketplace fixture',
            $response->json('result'),
        );
        $this->assertStringContainsString(
            'Store response schema fixture',
            $response->json('result'),
        );
        $this->assertStringContainsString(
            'data-target="listing-fixture"',
            $response->json('result'),
        );
        $this->assertStringContainsString('page=3', $response->json('result'));
        $this->assertStringContainsString(
            route('settings.plugins.install.items', ['filter' => 'purchased']),
            $response->json('result'),
        );
    }

    public static function legacyPluginSearches(): iterable
    {
        yield 'keyword takes priority' => [
            [
                'q' => 'two words',
                'author' => 'ignored',
                'tag' => 'ignored',
                'filter' => 'theme',
            ],
            [
                'query' => [
                    'two',
                    'words',
                ],
            ],
            'search',
        ];

        yield 'singular author parameter' => [
            [
                'author' => 'two authors',
                'tag' => 'ignored',
                'filter' => 'theme',
            ],
            [
                'authors' => [
                    'two',
                    'authors',
                ],
            ],
            null,
        ];

        yield 'singular tag parameter' => [
            [
                'tag' => 'two tags',
                'filter' => 'theme',
            ],
            [
                'tags' => [
                    'two',
                    'tags',
                ],
            ],
            null,
        ];

        yield 'collection filter' => [
            [
                'filter' => 'theme',
            ],
            [
                'collection' => 'theme',
                'order' => null,
                'order_type' => null,
            ],
            'theme',
        ];
    }

    public function test_legacy_purchases_link_settings_without_token(): void
    {
        $config = app(ConfigManager::class)->get('plugin');
        $config->set('site_token', null);
        app(ConfigManager::class)->modify($config);

        $provider = $this->mock(PluginProvider::class);
        $provider->shouldNotReceive('search');
        $provider->shouldNotReceive('purchased');

        $this->withoutMiddleware();

        $response = $this->getJson(route(
            'settings.plugins.install.items',
            ['filter' => 'purchased'],
            false,
        ))
            ->assertOk()
            ->assertJsonPath('data.filter', 'purchased');

        $this->assertStringContainsString(
            route('settings.setting.edit'),
            $response->json('result'),
        );
    }

    public function test_invalid_cards_leave_valid_results_visible(): void
    {
        $listing = $this->pluginStoreListing(1);
        $invalid = clone $listing->items->data[0];
        unset($invalid->title);
        $badDownloads = clone $listing->items->data[0];
        $badDownloads->downloadeds = [];
        array_unshift($listing->items->data, $invalid, null, $badDownloads);

        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->andReturn($listing);
        $provider->shouldReceive('getPluginCategories')
            ->once()
            ->andReturn([]);

        $this->withoutMiddleware()
            ->getJson(route('settings.extension.install', [], false))
            ->assertOk()
            ->assertJsonPath('storeError', xe_trans('xe::failToLoadStorePlugins'))
            ->assertJsonCount(2, 'extensions.data')
            ->assertJsonPath('extensions.data.0.plugin_id', 'listing-fixture')
            ->assertJsonPath('extensions.total', 13);
    }

    public function test_unresponsive_store_shows_safe_error(): void
    {
        // The listening socket completes TCP connections but never sends an HTTP response.
        $server = stream_socket_server('tcp://127.0.0.1:0');

        try {
            $storeAddress = stream_socket_get_name($server, false);
            $this->app->instance(PluginProvider::class, new PluginProvider('http://'.$storeAddress));

            $this->withoutMiddleware()
                ->getJson(route('settings.extension.install', [], false))
                ->assertOk()
                ->assertJsonPath('storeError', xe_trans('xe::failToLoadStorePlugins'))
                ->assertJsonPath('extensions.data', [])
                ->assertDontSee($storeAddress);
        } finally {
            fclose($server);
        }
    }

    public function test_pagination_keeps_sort_and_hides_credentials(): void
    {
        $config = app(ConfigManager::class)->get('plugin');
        $config->set('site_token', 'server-store-token');
        app(ConfigManager::class)->modify($config);

        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->with(Mockery::capture($filters), 1)
            ->andReturn($this->pluginStoreListing(1));
        $provider->shouldReceive('getPluginCategories')
            ->once()
            ->with('extension')
            ->andReturn([]);

        $this->withoutMiddleware();

        $response = $this->getJson(route(
            'settings.extension.install',
            [
                'query' => 'calendar',
                'order_key' => 5,
                'site_token' => 'request-store-token',
            ],
            false,
        ))
            ->assertOk()
            ->assertJsonMissingPath('pluginHandler');

        $this->assertIsArray($filters);
        $this->assertInstanceOf(SensitiveParameterValue::class, $filters['site_token']);
        $this->assertSame('server-store-token', $filters['site_token']->getValue());
        unset($filters['site_token']);

        $this->assertSame(
            [
                'query' => 'calendar',
                'collection' => 'extension',
                'sale_type' => 'free',
                'order' => 'price',
                'order_type' => 'desc',
            ],
            $filters,
        );

        parse_str(
            parse_url($response->json('extensions.next_page_url'), PHP_URL_QUERY),
            $query,
        );

        $this->assertSame('5', $query['order_key']);
        $this->assertSame('calendar', $query['query']);
        $this->assertSame('2', $query['page']);
        $this->assertArrayNotHasKey('site_token', $query);

        $response
            ->assertDontSee('server-store-token', false)
            ->assertDontSee('request-store-token', false);
    }

    public function test_invalid_ids_block_operations(): void
    {
        $this->app->instance(PluginHandler::class, $this->handler);
        $this->app->instance(Operator::class, $this->operator);

        $this->mock(PluginProvider::class)
            ->shouldReceive('findAll')
            ->once()
            ->with(['store-package'])
            ->andReturn([
                [
                    'plugin_id' => '../invalid',
                ],
            ]);

        $this->withoutMiddleware();

        foreach (['first,second', 'store-package'] as $id) {
            $this->postJson(
                route('settings.plugins.install', [], false),
                [
                    'pluginId' => [
                        $id,
                    ],
                ],
            )->assertStatus(422);

            $this->assertNull($this->operator->getOperation());
        }
    }

    public function test_unknown_package_blocks_operations(): void
    {
        $this->app->instance(PluginHandler::class, $this->handler);
        $this->app->instance(Operator::class, $this->operator);

        $this->mock(PluginProvider::class)
            ->shouldReceive('findAll')
            ->once()
            ->with(['missing'])
            ->andReturn([]);

        $this->withoutMiddleware();

        $this->postJson(
            route('settings.plugins.install', [], false),
            [
                'pluginId' => [
                    'missing',
                ],
            ],
        )
            ->assertStatus(422);

        $this->assertNull($this->operator->getOperation());
    }

    public function test_legacy_install_queues_canonical_packages(): void
    {
        $this->app['config']->set('xe.console_allow_url_fopen', false);

        $queued = [];

        Artisan::shouldReceive('call')
            ->once()
            ->with('plugin:install', Mockery::type('array'))
            ->andReturnUsing(function (string $command, array $parameters) use (&$queued): int {
                $queued = [$command, $parameters];

                return 0;
            });

        $this->app->instance(PluginHandler::class, $this->handler);
        $this->app->instance(Operator::class, $this->operator);

        $provider = $this->mock(PluginProvider::class);

        $provider->shouldReceive('findAll')
            ->once()
            ->with(['store-package'])
            ->andReturn([
                [
                    'plugin_id' => 'canonical-package',
                ],
            ]);

        $this->withoutMiddleware();

        $this->post(
            route('settings.plugins.install', [], false),
            [
                'pluginId' => [
                    'store-package',
                ],
            ],
        )
            ->assertRedirect(route('settings.operation.index'))
            ->assertSessionHas(
                'alert',
                [
                    'type' => 'success',
                    'message' => xe_trans('xe::installingPlugin'),
                ],
            );

        $this->assertSame('plugin:install', $queued[0]);

        $this->assertSame(
            [
                'plugin' => [
                    'canonical-package',
                ],
                '--no-interaction' => true,
                '--operation-id' => $this->operator->getId(),
            ],
            $queued[1],
        );
    }

    private function pluginStoreListing(int $page): object
    {
        return (object) [
            'items' => (object) [
                'data' => [
                    (object) [
                        'plugin_id' => 'listing-fixture',
                        'icon' => 'https://example.invalid/plugin.png',
                        'title' => 'Marketplace contract fixture',
                        'author' => 'Fixture author',
                        'price' => 0,
                        'latest_release' => (object) ['description' => 'Store response schema fixture'],
                        'downloadeds' => 12,
                        'category_titles' => [
                            'Extensions',
                        ],
                        'is_free' => true,
                        'is_purchased' => false,
                    ],
                    (object) [
                        'plugin_id' => 'unreleased-fixture',
                        'icon' => 'https://example.invalid/plugin.png',
                        'title' => 'Unreleased marketplace fixture',
                        'author' => 'Fixture author',
                        'price' => 0,
                        'latest_release' => null,
                        'downloadeds' => 0,
                        'category_titles' => [
                            'Extensions',
                        ],
                        'is_free' => true,
                        'is_purchased' => false,
                    ],
                ],
                'total' => 13,
                'per_page' => 6,
                'current_page' => $page,
            ],
            'counts' => (object) [
                'free' => 13,
                'charge' => 0,
                'mySite' => 0,
            ],
        ];
    }
}
