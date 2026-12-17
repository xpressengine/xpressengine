<?php

/**
 * RequestTest.php
 *
 * PHP version 7
 *
 * @category    Tests
 * @package     Tests\Feature
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Tests\TestCase;
use Xpressengine\Http\Request;

class RequestTest extends TestCase
{
    public function testLaravelRequestPreservesInputAndMobilePreference()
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

        $response = $this->call('POST', '/request-test', ['title' => ' XE '], ['mobile' => '1'], [], [
            'HTTP_X_REQUEST_TEST' => 'example',
        ]);

        $response->assertStatus(200)->assertExactJson([
            'input' => 'XE',
            'original' => ' XE ',
            'header' => 'example',
            'cookie' => '1',
            'mobile' => true,
        ]);
    }

    public function testExistingXeRequestKeepsItsIdentityAndMobileOverride()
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
