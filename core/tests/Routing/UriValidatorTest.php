<?php

/**
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Tests\Routing;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Routing\UriValidator;

/**
 * Class UriValidatorTest
 *
 * @package Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class UriValidatorTest extends TestCase
{
    /**
     * @var
     */
    protected $uriValidator;

    /**
     * @var
     */
    protected $route;

    /**
     * @var
     */
    protected $request;

    /**
     * tearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        m::close();
    }

    /**
     * testRootUri
     *
     * @return void
     */
    public function testRootUri()
    {
        /**
         * @var Route $route;
         * @var Request $request;
         * @var UriValidator $uriValidator;
         */
        $route = $this->route;

        $request = $this->request;
        $request->shouldReceive('is')->with('/')->andReturn(true);
        $route->shouldReceive('uri')->andReturn('{instanceGroup}');
        $route->shouldReceive('getPrefix')->andReturn('{instanceGroup}');

        $uriValidator = $this->uriValidator;

        $result = $uriValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * testHomeUri
     *
     * @return void
     */
    public function testHomeUri()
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
        $request->shouldReceive('is')->with('/')->andReturn(false);
        $request->shouldReceive('decodedPath')->andReturn('home');
        $route->shouldReceive('uri')->andReturn('{instanceGroup}');

        $uriValidator = $this->uriValidator;

        $result = $uriValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * setUp
     *
     * @return void
     */
    public function testHomeDoesNotMatchInstanceSubroutes(): void
    {
        $request = Request::create('/');
        foreach (['{instanceGroup}/create', '{instanceGroup}/search', '{instanceGroup}/{id?}'] as $uri) {
            $route = new Route('GET', substr($uri, strlen('{instanceGroup}/')), static fn () => null);
            $route->prefix('{instanceGroup}');
            $this->assertFalse((bool) $this->uriValidator->matches($route, $request));
        }
    }

    protected function setUp(): void
    {
        /**
         * @var Route $route
         * @var Request $request
         */
        $route = m::mock('Illuminate\Routing\Route');
        $request = m::mock('Illuminate\Http\Request');

        $uriValidator = new UriValidator;
        $this->uriValidator = $uriValidator;

        $this->route = $route;
        $this->request = $request;

        parent::setUp();
    }
}
