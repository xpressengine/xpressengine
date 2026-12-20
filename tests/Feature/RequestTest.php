<?php

/**
 * Class RequestTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Tests\TestCase;
use Xpressengine\Http\Request;

/**
 * Class RequestTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RequestTest extends TestCase
{
    public function test_laravel_request_preserves_input_and_mobile_preference()
    {
        $this->app->make('router')->post('/request-test', function () {
            $request = request();

            return [
                'input' => $request->input('title'),
                'original' => $request->originInput('title'),
                'header' => $request->header('X-Request-Test'),
                'cookie' => $request->cookie('mobile'),
                'mobile' => $request->isMobile(),
            ];
        });

        $response = $this->call(
            'POST',
            '/request-test',
            ['title' => ' XE '],
            ['mobile' => '1'],
            [],
            [
                'HTTP_X_REQUEST_TEST' => 'example',
            ],
        );

        $response->assertStatus(200)->assertExactJson([
            'input' => 'XE',
            'original' => ' XE ',
            'header' => 'example',
            'cookie' => '1',
            'mobile' => true,
        ]);
    }

    public function test_existing_xe_request_keeps_its_identity_and_mobile_override()
    {
        $this->app->make('router')->get('/request-test', function () {
            return ['mobile' => request()->isMobile()];
        });

        $request = Request::create('/request-test?_m=0', 'GET', [], ['mobile' => '1']);
        $kernel = $this->app->make(Kernel::class);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        $this->assertSame($request, $this->app->make('request'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['mobile' => false], json_decode($response->getContent(), true));
    }
}
