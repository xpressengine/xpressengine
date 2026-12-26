<?php

/**
 * Class UriValidatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Routing;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Routing\UriValidator;

/**
 * Class UriValidatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UriValidatorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected $uriValidator;

    protected $route;

    protected $request;

    /**
     * @return void
     */
    public function test_root_uri()
    {
        /**
         * @var Route $route;
         * @var Request $request;
         * @var UriValidator $uriValidator;
         */
        $route = $this->route;

        $request = $this->request;
        $request->shouldReceive('is')
            ->with('/')
            ->andReturn(true);

        $route->shouldReceive('uri')->andReturn('{instanceGroup}');
        $route->shouldReceive('getPrefix')->andReturn('{instanceGroup}');

        $uriValidator = $this->uriValidator;

        $result = $uriValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * 홈("/")은 인스턴스의 하위 라우트(예: /preview)와 일치하지 않아야 한다.
     *
     * @return void
     */
    public function test_root_skips_nested_instance_routes()
    {
        $this->request->shouldReceive('is')
            ->with('/')
            ->andReturn(true);

        $this->route->shouldReceive('uri')
            ->andReturn('{instanceGroup}/preview');
        $this->route->shouldReceive('getPrefix')
            ->andReturn('{instanceGroup}');

        $this->assertFalse($this->uriValidator->matches($this->route, $this->request));
    }

    /**
     * @return void
     */
    public function test_home_uri()
    {
        /**
         * @var Route $route;
         * @var Request $request;
         * @var UriValidator $uriValidator;
         */
        $route = $this->route;
        $route->shouldReceive('getCompiled')->andReturn($route);
        $route->shouldReceive('getRegex')->andReturn('#^/home$#s');

        $request = $this->request;
        $request->shouldReceive('decodedPath')->andReturn('home');
        $request->shouldReceive('is')
            ->with('/')
            ->andReturn(false);

        $route->shouldReceive('uri')->andReturn('{instanceGroup}');

        $uriValidator = $this->uriValidator;

        $result = $uriValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * setUp
     */
    protected function setUp(): void
    {
        /**
         * @var Route $route
         * @var Request $request
         */
        $route = m::mock('Illuminate\Routing\Route');
        $request = m::mock('Illuminate\Http\Request');

        $uriValidator = new UriValidator();
        $this->uriValidator = $uriValidator;

        $this->route = $route;
        $this->request = $request;

        parent::setUp();
    }
}
