<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

final class PluginDependencyDisplayTest extends TestCase
{
    use DatabaseTransactions;

    public function test_theme_marks_missing_direct_dependencies(): void
    {
        $this->get(route('settings.theme.installed', [], false))
            ->assertOk()
            ->assertSeeInOrder(
                [
                    xe_trans('xe::pluginRequires'),
                    $this->link('board'),
                    'Board',
                    xe_trans('xe::inactive'),
                    'banner',
                    xe_trans('xe::notInstalledYet'),
                ],
                false,
            )
            ->assertDontSee($this->link('comment'), false)
            ->assertDontSee(route('settings.plugins.show', ['pluginId' => 'banner']));
    }

    public function test_filters_keep_two_way_cross_category_links(): void
    {
        $this->get(route('settings.extension.installed', ['query' => 'board'], false))
            ->assertOk()
            ->assertSeeInOrder(
                [
                    xe_trans('xe::pluginRequires'),
                    $this->link('comment'),
                    'Comment',
                    xe_trans('xe::active'),
                    xe_trans('xe::pluginRequiredBy'),
                    $this->link('together'),
                    'Together',
                    xe_trans('xe::inactive'),
                ],
                false,
            );
    }

    public function test_detail_shows_path_versions_and_statuses(): void
    {
        $this->mock(PluginProvider::class)
            ->shouldReceive('sync')
            ->once();

        $response = $this->get(route('settings.plugins.show', ['pluginId' => 'together'], false))
            ->assertOk();

        $text = preg_replace(
            '/\s+/u',
            ' ',
            html_entity_decode(strip_tags($response->getContent())),
        );

        $this->assertStringContainsString('직접 Together → Board', $text);
        $this->assertStringContainsString('간접 Together → Board → Comment', $text);
        $this->assertStringContainsString(
            '^2.0 Board '.xe_trans('xe::installed').' 2.1 '.xe_trans('xe::inactive'),
            $text,
        );
        $this->assertStringContainsString(
            '^3.0 Comment '.xe_trans('xe::installed').' 3.1 '.xe_trans('xe::active'),
            $text,
        );
        $this->assertStringContainsString(
            '>=1.2 banner '.xe_trans('xe::notInstalledYet'),
            $text,
        );
    }

    public function test_installed_popup_shows_local_reverse_paths(): void
    {
        $this->mock(PluginProvider::class)
            ->shouldReceive('find')
            ->once()
            ->with('comment')
            ->andReturnNull();

        $html = $this->getJson(route('settings.plugins.detail', ['pluginId' => 'comment'], false))
            ->assertOk()
            ->assertJsonMissingPath('dependencyGraph')
            ->json('result');

        $text = preg_replace('/\s+/u', ' ', strip_tags($html));

        $this->assertStringContainsString('Together → Board → Comment', $text);
        $this->assertStringContainsString('^2.0 Together '.xe_trans('xe::installed'), $text);
        $this->assertStringContainsString($this->link('together'), $html);
    }

    #[DataProvider('storeListings')]
    public function test_cards_use_only_known_store_requirements(string $type): void
    {
        $item = (object) [
            'plugin_id' => 'store-theme',
            'title' => 'New theme',
            'icon' => '',
            'author' => 'Vendor',
            'price' => 0,
            'downloadeds' => 0,
            'is_free' => true,
            'require' => (object) [
                'xpressengine-plugin/board' => '<4',
                'xpressengine-plugin/malformed' => [
                    'not a constraint',
                ],
                'vendor/library' => '^9.0',
            ],
        ];

        $unknown = clone $item;
        $unknown->plugin_id = 'unreleased';
        unset($unknown->require);

        $provider = $this->mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->andReturn(
                (object) [
                    'items' => (object) [
                        'data' => [
                            $item,
                            $unknown,
                        ],
                        'total' => 2,
                    ],
                ],
            );
        $provider->shouldReceive('getPluginCategories')
            ->once()
            ->andReturn([]);
        $provider->shouldNotReceive('find');

        $this->get(route('settings.'.$type.'.install', [], false))
            ->assertOk()
            ->assertSee('board (<4)')
            ->assertSee(xe_trans('xe::storePluginRequirementsUnknown'))
            ->assertDontSee('^9.0')
            ->assertDontSee('malformed')
            ->assertDontSee($this->link('board'), false)
            ->assertDontSee($this->link('comment'), false);
    }

    public static function storeListings(): iterable
    {
        yield ['extension'];
        yield ['theme'];
    }

    public function test_store_popup_escapes_version_constraints(): void
    {
        $this->mock(PluginProvider::class)
            ->shouldReceive('find')
            ->once()
            ->andReturn(
                (object) [
                    'plugin_id' => 'new-theme',
                    'title' => 'New theme',
                    'latest_release' => (object) [
                        'composer' => (object) [
                            'require' => (object) ['xpressengine-plugin/board' => '<script>'],
                        ],
                    ],
                ],
            );

        $html = $this->getJson(route('settings.plugins.detail', ['pluginId' => 'new-theme'], false))
            ->assertOk()
            ->json('result');

        $this->assertStringContainsString('board (&lt;script&gt;)', $html);
        $this->assertStringNotContainsString($this->link('comment'), $html);
    }

    public function test_unreleased_popup_marks_unknown_requirements(): void
    {
        $this->mock(PluginProvider::class)
            ->shouldReceive('find')
            ->once()
            ->andReturn(
                (object) [
                    'plugin_id' => 'unreleased',
                    'title' => 'Unreleased theme',
                    'latest_release' => null,
                ],
            );

        $html = $this->getJson(route('settings.plugins.detail', ['pluginId' => 'unreleased'], false))
            ->assertOk()
            ->json('result');

        $this->assertStringContainsString('Unreleased theme', $html);
        $this->assertStringContainsString(
            xe_trans('xe::storePluginRequirementsUnknown'),
            $html,
        );
        $this->assertStringNotContainsString(xe_trans('xe::noPlugins'), $html);
    }

    #[DataProvider('storeListings')]
    public function test_listing_data_hides_local_graph(string $type): void
    {
        $this->getJson(route('settings.'.$type.'.installed', [], false))
            ->assertOk()
            ->assertJsonPath($type.'s.0.id', $type === 'theme' ? 'together' : 'board')
            ->assertJsonMissingPath('handler')
            ->assertJsonMissingPath('dependencyGraph');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $admin = new User;
        $admin->status = User::STATUS_ACTIVATED;
        $admin->id = 'dependency-display-admin';
        $admin->rating = Rating::SUPER;
        $admin->display_name = 'Plugin admin';

        $this->actingAs($admin);

        xe_trans()->setLocales(['ko']);

        $messages = require resource_path(
            'lang/common.php',
        );

        foreach (
            [
                'pluginRequires',
                'pluginRequiredBy',
                'pluginDirectDependency',
                'pluginIndirectDependency',
                'pluginVersionConstraint',
                'storePluginRequirementsUnknown',
            ] as $key
        ) {
            xe_trans()->save('xe::'.$key, 'ko', $messages[$key]['ko']);
        }

        $plugins = new PluginCollection([
            'together' => $this->plugin(
                'together',
                [
                    'xpressengine-plugin/board' => '^2.0',
                    'xpressengine-plugin/banner' => '>=1.2',
                ],
            ),
            'board' => $this->plugin('board', ['xpressengine-plugin/comment' => '^3.0']),
            'comment' => $this->plugin('comment'),
        ]);

        $plugins->get('together')->setStatus(PluginHandler::STATUS_DEACTIVATED);
        $plugins->get('board')->setStatus(PluginHandler::STATUS_DEACTIVATED);
        $plugins->get('comment')->setStatus(PluginHandler::STATUS_ACTIVATED);

        $handler = $this->partialMock(PluginHandler::class);
        $handler->shouldReceive('getPlugins', 'getAllPlugins')->andReturn($plugins);
        $handler->shouldReceive('getUnresolvedComponents')->andReturn([]);
    }

    private function plugin(string $id, array $require = []): PluginEntity
    {
        $components = $id === 'together' ? [
            'theme/together' => [
                'name' => 'Together theme',
                'description' => 'Theme component',
            ],
        ] : [];

        $plugin = new PluginEntity(
            $id,
            __FILE__,
            '',
            [
                'name' => 'xpressengine-plugin/'.$id,
                'version' => $id === 'comment' ? '3.1' : '2.1',
                'require' => $require,
                'extra' => [
                    'xpressengine' => [
                        'component' => $components,
                    ],
                ],
            ],
        );

        $plugin->setRemoteData((object) []);

        return $plugin;
    }

    private function link(string $id): string
    {
        return 'href="'.route('settings.plugins.show', ['pluginId' => $id]).'"';
    }
}
