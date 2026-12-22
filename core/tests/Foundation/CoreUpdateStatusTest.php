<?php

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

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class CoreUpdateStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        define('__XE_VERSION__', '3.1.3');
    }

    public static function releases(): array
    {
        return [
            'index behind local files' => ['3.1.3', '3.1.2.zip', 'stale', '3.1.2', []],
            'matching release' => ['3.1.3', '3.1.3.zip', 'latest', '3.1.3', []],
            'only newer releases offered' => [
                '3.1.3', "3.1.10.zip\n3.1.3.zip\n3.1.4-rc.1.zip", 'updatable', '3.1.10', ['3.1.4-rc.1', '3.1.10'],
            ],
            'downloaded update pending' => ['3.1.2', '3.1.3.zip', 'updatable', '3.1.3', []],
            'installed ahead of files' => ['3.1.4', '3.1.5.zip', 'conflict', '3.1.5', []],
            'missing installed version' => [null, '3.1.3.zip', 'conflict', '3.1.3', []],
            'empty index' => ['3.1.3', " \r\n", 'unavailable', null, []],
            'error page returned with HTTP 200' => ['3.1.3', '<html>Bad gateway</html>', 'unavailable', null, []],
        ];
    }

    #[DataProvider('releases')]
    public function testAdminStatusDistinguishesRemoteAndLocalVersions(
        ?string $installed,
        string $index,
        string $status,
        ?string $latest,
        array $updates,
    ): void {
        $provider = $this->provider(new Response(200, [], $index));

        $this->assertSame([
            'coreStatus' => $status,
            'latest' => $latest,
            'updatables' => $updates,
        ], $provider->getCoreUpdateStatus($installed));
    }

    public function testNetworkFailureDoesNotConfirmLatestVersionOrSuggestTampering(): void
    {
        $provider = $this->provider(new ConnectException('Timeout', new Request('GET', 'https://example.test')));

        $this->assertSame([
            'coreStatus' => 'unavailable',
            'latest' => null,
            'updatables' => [],
        ], $provider->getCoreUpdateStatus('3.1.3'));
    }

    public function testUnsuccessfulResponseIsNotAnUpdateEvenIfItContainsVersions(): void
    {
        $provider = $this->provider(new Response(206, [], '3.1.4.zip'));

        $this->assertSame('unavailable', $provider->getCoreUpdateStatus('3.1.3')['coreStatus']);
    }

    public function testLocalConflictRemainsVisibleDuringOutage(): void
    {
        $provider = $this->provider(new Response(503));

        $this->assertSame('conflict', $provider->getCoreUpdateStatus('3.1.4')['coreStatus']);
    }

    private function provider(Response|ConnectException $response): ReleaseProvider
    {
        return new class(new Client(['handler' => new MockHandler([$response])])) extends ReleaseProvider
        {
            public function __construct(private Client $client)
            {
                parent::__construct(new Filesystem);
            }

            protected function getHttpClient(): Client
            {
                return $this->client;
            }
        };
    }
}
