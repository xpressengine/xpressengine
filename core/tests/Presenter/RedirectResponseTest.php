<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Presenter;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\RedirectResponse;

class RedirectResponseTest extends TestCase
{
    public function testHtmlKeepsTheRedirectAndLocation()
    {
        $request = Request::create('/save', 'POST', [], [], [], ['HTTP_ACCEPT' => 'text/html']);
        $response = new RedirectResponse('/articles/42');
        $response->setData(['message' => 'Saved']);

        $this->assertSame($response, $response->prepare($request));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/articles/42', $response->headers->get('Location'));
    }

    public function testJsonReturnsDataAndTheTargetLinkOnTheSameResponse()
    {
        $request = Request::create('/save', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $response = new RedirectResponse('/articles/42', 303, ['Content-Length' => '500']);
        $response->setData([
            'message' => 'Saved',
            'links' => ['href' => '/old'],
        ]);

        $this->assertSame($response, $response->prepare($request));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
        $this->assertFalse($response->headers->has('Location'));
        $this->assertFalse($response->headers->has('Content-Length'));
        $this->assertSame([
            'message' => 'Saved',
            'links' => [
                'rel' => 'self',
                'href' => '/articles/42',
            ],
        ], json_decode($response->getContent(), true));
    }

    public function testSymfonyHeadRequestPreparesJsonWithoutABody()
    {
        $request = SymfonyRequest::create('/save', 'HEAD', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $response = new RedirectResponse('/articles/42');

        $response->prepare($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
        $this->assertSame('', $response->getContent());
    }
}
