<?php

/**
 * Class JsonPresenterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Presenter;

use Illuminate\Contracts\Support\Arrayable;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Json\JsonPresenter;
use Xpressengine\Presenter\Presenter;

/**
 * Class JsonPresenterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class JsonPresenterTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var m\MockInterface|Presenter
     */
    protected $presenter;

    /**
     * set up
     */
    public function setUp(): void
    {
        $presenter = m::mock('Xpressengine\Presenter\Presenter');

        $this->presenter = $presenter;
    }

    /**
     * test renderer
     */
    public function test_renderer(): void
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

    public function test_json_keeps_scalars_and_maps_nested_objects(): void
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

        $this->assertSame(
            [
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
                        'owner' => [
                            'id' => 5,
                        ],
                    ],
                    [
                        'name' => 'board',
                        'visible' => false,
                    ],
                ],
            ],
            json_decode(
                $json,
                true,
                flags: JSON_THROW_ON_ERROR,
            ),
        );
    }
}
