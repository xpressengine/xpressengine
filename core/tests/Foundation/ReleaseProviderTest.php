<?php

namespace Xpressengine\Tests\Foundation;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Xpressengine\Foundation\ReleaseProvider;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ReleaseProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        define('__XE_VERSION__', '3.1.3');
    }

    public function testOnlyNewerReleasesAreAppliedOnceInVersionOrder()
    {
        $provider = $this->provider("3.1.10.zip\r\n3.1.2.zip\n3.1.3.zip\n3.1.4.zip\n3.1.4.zip\n");
        $this->assertSame(['3.1.4', '3.1.10'], $provider->getUpdatableVersions());
        $this->assertSame('3.1.10', $provider->getLatestCoreVersion());
    }

    public function testEmptyListIsCachedAndDoesNotOfferAnUpdate()
    {
        $provider = $this->provider("\r\n \n");
        $this->assertSame([], $provider->getUpdatableVersions());
        $this->assertSame(__XE_VERSION__, $provider->getLatestCoreVersion());
    }

    private function provider(string $versions): ReleaseProvider
    {
        return new class($versions) extends ReleaseProvider {
            private $client;

            public function __construct(string $versions)
            {
                parent::__construct(new Filesystem());
                $this->client = new Client(['handler' => new MockHandler([new Response(200, [], $versions)])]);
            }

            protected function getHttpClient()
            {
                return $this->client;
            }
        };
    }
}
