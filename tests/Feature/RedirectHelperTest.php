<?php

/**
 * Class RedirectHelperTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Tests\TestCase;
use Xpressengine\Http\Request;

/**
 * Class RedirectHelperTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RedirectHelperTest extends TestCase
{
    public function test_json_data_and_session_flashes_stay_separate(): void
    {
        $target = secure_url('articles/42');
        $json = Request::create(
            '/save',
            'POST',
            [],
            [],
            [],
            ['HTTP_ACCEPT' => 'application/json'],
        );

        $session = $this->app->make('session.store');

        foreach ([
            [],
            [
                'data' => null,
            ],
            [
                'data' => [],
            ],
            [
                'data' => [
                    'article' => 42,
                ],
            ],
        ] as $arguments) {
            $response = xe_redirect(
                'articles/42',
                303,
                ['X-Action' => 'saved'],
                true,
                ...$arguments,
            );

            $this->assertSame($target, $response->getTargetUrl());
            $this->assertSame($target, $response->headers->get('Location'));
            $this->assertSame(303, $response->getStatusCode());
            $this->assertSame('saved', $response->headers->get('X-Action'));

            $response->with('notice', 'Saved')->prepare($json);

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame(($arguments['data'] ?? []) + [
                'links' => [
                    'rel' => 'self',
                    'href' => $target,
                ],
            ], json_decode($response->getContent(), true));

            $session->ageFlashData();

            $this->assertSame('Saved', $session->get('notice'));
            $this->assertFalse($session->has('article'));

            $session->ageFlashData();

            $this->assertFalse($session->has('notice'));
        }
    }
}
