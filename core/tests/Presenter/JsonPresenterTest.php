<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Presenter;

use Illuminate\Contracts\Support\Arrayable;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Json\JsonPresenter;

/**
 * JsonRendererTest
 * @package Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class JsonPresenterTest extends TestCase
{
    /**
     * @var m\MockInterface|\Xpressengine\Presenter\Presenter
     */
    protected $presenter;

    /**
     * tear down
     *
     * @return void
     */
    public function tearDown(): void
    {
        m::close();
    }

    /**
     * set up
     *
     * @return void
     */
    public function setUp(): void
    {
        $presenter = m::mock('Xpressengine\Presenter\Presenter');

        $this->presenter = $presenter;
    }

    /**
     * test renderer
     *
     * @return void
     */
    public function testRenderer()
    {
        $presenter = $this->presenter;
        $renderer = new JsonPresenter($presenter);

        $presenter->shouldReceive('getData')->andReturn([
            'key1' => 'value1',
            'key2' => [
                'key2-1' => 'value2-1',
                'key2-2' => 'value2-2',
            ],
        ]);

        $this->assertEquals('json', $renderer->format());
        $result = $renderer->render();
        $this->assertEquals('value1', json_decode($result, true)['key1']);
    }

    public function testRenderPreservesScalarTypesAndConvertsNestedObjects(): void
    {
        $this->presenter->shouldReceive('getData')->andReturn([
            'label' => '0',
            'count' => 0,
            'ratio' => 1.25,
            'enabled' => false,
            'next' => null,
            'items' => [
                [
                    'values' => [
                        false,
                        null,
                        0,
                    ],
                    'owner' => (object) ['id' => 5],
                ],
                new class implements Arrayable
                {
                    public function toArray(): array
                    {
                        return [
                            'name' => 'board',
                            'visible' => false,
                        ];
                    }
                },
            ],
        ]);

        $json = (new JsonPresenter($this->presenter))->render();

        $this->assertSame([
            'label' => '0',
            'count' => 0,
            'ratio' => 1.25,
            'enabled' => false,
            'next' => null,
            'items' => [
                [
                    'values' => [
                        false,
                        null,
                        0,
                    ],
                    'owner' => ['id' => 5],
                ],
                [
                    'name' => 'board',
                    'visible' => false,
                ],
            ],
        ], json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }
}
