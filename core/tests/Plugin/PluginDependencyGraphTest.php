<?php

namespace Xpressengine\Tests\Plugin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;
use Xpressengine\Plugin\PluginEntity;

final class PluginDependencyGraphTest extends TestCase
{
    public function test_cycles_allow_two_way_lookup(): void
    {
        $theme = $this->plugin(
            'theme',
            [
                'xpressengine-plugin/board' => '^1.0',
                'xpressengine-plugin/banner' => '*',
            ],
        );

        $board = $this->plugin('board', ['xpressengine-plugin/comment' => '~2.0']);
        $banner = $this->plugin('banner', ['xpressengine-plugin/comment' => '*']);
        $comment = $this->plugin('comment', ['xpressengine-plugin/theme' => '*']);
        $graph = new PluginDependencyGraph([$theme, $board, $banner, $comment]);

        self::assertSame(['board' => '^1.0', 'banner' => '*'], $graph->requirements('theme'));
        self::assertSame(
            ['board' => $board, 'banner' => $banner],
            $graph->dependents('comment'),
        );

        self::assertSame(
            [
                'board' => [
                    'theme',
                    'board',
                ],
                'banner' => [
                    'theme',
                    'banner',
                ],
                'comment' => [
                    'theme',
                    'board',
                    'comment',
                ],
            ],
            $graph->paths('theme'),
        );

        self::assertSame(
            ['comment', 'board', 'theme'],
            $graph->paths('comment', reverse: true)['theme'],
        );
    }

    public function test_lists_missing_plugins_but_not_libraries(): void
    {
        $require = [
            'php' => '^8.3',
            'ext-json' => '*',
            'xpressengine/xpressengine' => '^3.2',
            'some/library' => '*',
            'xpressengine-plugin/comment' => '^2',
            'private/banner' => '1.0',
        ];

        $board = $this->plugin('board', $require);
        $banner = $this->plugin('banner', [], 'private');
        $graph = new PluginDependencyGraph([$board, $banner]);

        self::assertSame(
            ['comment' => '^2'],
            PluginDependencyGraph::requirementsFrom($require),
        );
        self::assertSame(
            ['comment' => '^2', 'banner' => '1.0'],
            $graph->requirements('board'),
        );
        self::assertSame($banner, $graph->plugin('banner'));
        self::assertNull($graph->plugin('comment'));
        self::assertSame(['board' => $board], $graph->dependents('comment'));
    }

    public function test_same_id_from_wrong_vendor_cannot_match(): void
    {
        $graph = new PluginDependencyGraph([
            $this->plugin('board', ['xpressengine-plugin/comment' => '*']),
            $this->plugin('comment', [], 'other'),
        ]);

        self::assertSame([], $graph->dependents('comment'));
        self::assertSame(
            ['xpressengine-plugin/comment' => '*'],
            $graph->requirements('board'),
        );
    }

    private function plugin(string $id, array $require, string $vendor = 'xpressengine-plugin'): PluginEntity
    {
        return new PluginEntity(
            $id,
            '',
            '',
            [
                'name' => $vendor.'/'.$id,
                'require' => $require,
            ],
        );
    }
}
