<?php

/**
 * Class CoreUpdateStatusTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Foundation;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Xpressengine\Foundation\ReleaseProvider;

/**
 * Class CoreUpdateStatusTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class CoreUpdateStatusTest extends TestCase
{
    public static function releases(): array
    {
        return [
            'index behind local files' => [
                '3.1.3',
                '3.1.2.zip',
                'stale',
                '3.1.2',
                [],
            ],
            'matching release' => [
                '3.1.3',
                '3.1.3.zip',
                'latest',
                '3.1.3',
                [],
            ],
            'only newer releases offered' => [
                '3.1.3',
                "3.1.10.zip\n3.1.3.zip\n3.1.4-rc.1.zip",
                'updatable',
                '3.1.10',
                [
                    '3.1.4-rc.1',
                    '3.1.10',
                ],
            ],
            'downloaded update pending' => [
                '3.1.2',
                '3.1.3.zip',
                'updatable',
                '3.1.3',
                [],
            ],
            'installed ahead of files' => [
                '3.1.4',
                '3.1.5.zip',
                'conflict',
                '3.1.5',
                [],
            ],
            'missing installed version' => [
                null,
                '3.1.3.zip',
                'conflict',
                '3.1.3',
                [],
            ],
            'empty index' => [
                '3.1.3',
                " \r\n",
                'unavailable',
                null,
                [],
            ],
            'error page returned with HTTP 200' => [
                '3.1.3',
                '<html>Bad gateway</html>',
                'unavailable',
                null,
                [],
            ],
        ];
    }

    #[DataProvider('releases')]
    public function test_admin_separates_local_and_remote_versions(
        ?string $installed,
        string $index,
        string $status,
        ?string $latest,
        array $updates,
    ): void {
        $provider = $this->provider(new Response(200, [], $index));

        $this->assertSame(
            [
                'coreStatus' => $status,
                'latest' => $latest,
                'updatables' => $updates,
            ],
            $provider->getCoreUpdateStatus($installed),
        );
    }

    public function test_network_error_means_unavailable(): void
    {
        $provider = $this->provider(new ConnectException(
            'Timeout',
            new Request('GET', 'https://example.test'),
        ));

        $this->assertSame(
            [
                'coreStatus' => 'unavailable',
                'latest' => null,
                'updatables' => [],
            ],
            $provider->getCoreUpdateStatus('3.1.3'),
        );
    }

    public function test_unsuccessful_response_rejects_listed_updates(): void
    {
        $provider = $this->provider(new Response(206, [], '3.1.4.zip'));

        $this->assertSame(
            'unavailable',
            $provider->getCoreUpdateStatus('3.1.3')['coreStatus'],
        );
    }

    public function test_local_conflict_remains_visible_during_outage(): void
    {
        $provider = $this->provider(new Response(503));

        $this->assertSame('conflict', $provider->getCoreUpdateStatus('3.1.4')['coreStatus']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        define('__XE_VERSION__', '3.1.3');
    }

    private function provider(Response|ConnectException $response): ReleaseProvider
    {
        return new ReleaseProvider(
            new Filesystem(),
            new Client(['handler' => new MockHandler([$response])]),
        );
    }
}
