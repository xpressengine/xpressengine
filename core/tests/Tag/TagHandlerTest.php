<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Tag;

use Illuminate\Database\Eloquent\Collection;
use Mockery as m;
use Xpressengine\Tag\TagHandler;

class TagHandlerTest extends \PHPUnit\Framework\TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testSet()
    {
        m::mock('alias:XeDB')->shouldReceive('transaction')->once()->andReturnUsing(function ($callback) {
            return $callback();
        });

        list($repo, $decomposer) = $this->getMocks();
        $taggableId = 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx';

        $instance = new TagHandler($repo, $decomposer);

        $mockTagExists1 = m::mock('Xpressengine\Tag\Tag');
        $mockTagExists1->shouldReceive('getKey')->andReturn(1);
        $mockTagExists1->shouldReceive('hasMacro')->andReturn(false);
        $mockTagExists1->shouldReceive('getAttribute')->with('word')->andReturn('laravel');
        $mockTagExists1->shouldReceive('offsetExists')->andReturn(true);
        $mockTagExists1->shouldReceive('offsetGet')->with('word')->andReturn('laravel');
        $mockTagExists2 = m::mock('Xpressengine\Tag\Tag');
        $mockTagExists2->shouldReceive('getKey')->andReturn(2);
        $mockTagExists2->shouldReceive('getAttribute')->with('word')->andReturn('cms');
        $mockTagExists2->shouldReceive('offsetExists')->andReturn(true);
        $mockTagExists2->shouldReceive('offsetGet')->with('word')->andReturn('cms');

        $repo->shouldReceive('query')->once()->andReturnSelf();
        $repo->shouldReceive('where')->once()->with('instance_id', '=', null)->andReturnSelf();
        $repo->shouldReceive('whereRaw')->once()
            ->with('BINARY `word` IN (?, ?, ?)', [
                'laravel',
                'cms',
                'xpressengine',
            ])->andReturnSelf();
        $repo->shouldReceive('get')->once()->andReturn(new Collection([
            $mockTagExists2,
            $mockTagExists1,
        ]));

        $decomposer->shouldReceive('execute')->once()->with('xpressengine')->andReturn('xpressengine');
        $mockTagNew = m::mock('Xpressengine\Tag\Tag')->shouldAllowMockingProtectedMethods();
        $mockTagNew->shouldReceive('getKey')->andReturn(5);
        $mockTagNew->shouldReceive('hasMacro')->andReturn(false);
        $mockTagNew->shouldReceive('getAttribute')->with('word')->andReturn('xpressengine');

        $repo->shouldReceive('create')->once()->with([
            'word' => 'xpressengine',
            'decomposed' => 'xpressengine',
            'instance_id' => null,
        ])->andReturn($mockTagNew);

        $tags = [
            $mockTagExists1,
            $mockTagExists2,
            $mockTagNew,
        ];

        $repo->shouldReceive('sync')->once()->with($taggableId, $tags)->passthru();

        $connection = m::mock('Xpressengine\Database\VirtualConnection');
        $repo->shouldReceive('createModel->getConnection')->once()->andReturn($connection);

        foreach ($tags as $position => $tag) {
            $tag->shouldReceive('getTaggableTable')->andReturn('taggables');
            $relation = m::mock('Xpressengine\Database\DynamicQuery');
            $connection->shouldReceive('table')->once()->with('taggables')->andReturn($relation);
            $relation->shouldReceive('where')->once()->with('tag_id', $tag->getKey())->andReturnSelf();
            $relation->shouldReceive('where')->once()->with('taggable_id', $taggableId)->andReturnSelf();
            $relation->shouldReceive('exists')->once()->andReturn($tag !== $mockTagNew);

            if ($tag !== $mockTagNew) {
                $relation->shouldReceive('update')->once()->with(['position' => $position]);
            }
        }

        $connection->shouldReceive('table')->once()->with('taggables')->andReturn($relation);
        $relation->shouldReceive('insertOrIgnore')->once()->with(m::subset([
            'tag_id' => 5,
            'taggable_id' => $taggableId,
            'position' => 2,
        ]))->andReturn(1);
        $mockTagNew->shouldReceive('increment')->once()->with('count');

        $mockTagOld1 = m::mock('Xpressengine\Tag\Tag');
        $mockTagOld1->shouldReceive('getKey')->andReturn(3);
        $mockTagOld2 = m::mock('Xpressengine\Tag\Tag');
        $mockTagOld2->shouldReceive('getKey')->andReturn(4);

        $repo->shouldReceive('detach')->once()->with($taggableId, m::on(function ($collection) {
            return array_values($collection->modelKeys()) === [
                3,
                4,
            ];
        }));

        $repo->shouldReceive('fetchByTaggable')->once()->with($taggableId)->andReturn(
            new Collection([
                $mockTagExists1,
                $mockTagExists2,
                $mockTagOld1,
                $mockTagOld2,
            ]),
        );

        $repo->shouldReceive('newCollection')->once()->with($tags)->andReturn(new Collection($tags));

        $collection = $instance->set($taggableId, [
            'laravel',
            'cms',
            'xpressengine',
        ]);

        $keys = [];

        foreach ($collection as $item) {
            $keys[] = $item->getKey();
        }

        $this->assertEquals([
            1,
            2,
            5,
        ], $keys);
    }

    public function testSimilar()
    {
        list($repo, $decomposer) = $this->getMocks();

        $instance = new TagHandler($repo, $decomposer);

        $mockModel = m::mock('Xpressengine\Tag\Tag');

        $decomposer->shouldReceive('execute')->once()->with('x')->andReturn('x');
        $repo->shouldReceive('fetchSimilar')->once()->with('x', 10, 'someId')->andReturn([$mockModel]);

        $tags = $instance->similar('x', 10, 'someId');

        $this->assertInstanceOf('Xpressengine\Tag\Tag', current($tags));
    }

    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Tag\TagRepository'),
            m::mock('Xpressengine\Tag\Decomposer'),
        ];
    }
}
