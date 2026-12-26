<?php

/**
 * Class SiteServiceProviderTest
 *
 * @category    Unit
 * @package     Tests\Unit\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Providers;

use App\Providers\SiteServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Http\Request;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Site\SiteRepository;

/**
 * Class SiteServiceProviderTest
 *
 * @category    Unit
 * @package     Tests\Unit\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SiteServiceProviderTest extends TestCase
{
    private ?Container $previousContainer = null;

    #[DataProvider('registeredHosts')]
    public function test_http_boot_resolves_the_registered_site(
        string $url,
        string $scriptName,
        array $lookups,
    ): void {
        $site = new Site();
        $repository = $this->createMock(SiteRepository::class);
        $actualLookups = [];

        $repository->expects(self::exactly(count($lookups)))
            ->method('findBy')
            ->willReturnCallback(static function (string $column, string $host) use (
                $site,
                $lookups,
                &$actualLookups
            ): ?Site {
                self::assertSame('host', $column);

                $actualLookups[] = $host;

                return $host === $lookups[array_key_last($lookups)] ? $site : null;
            });

        $handler = new SiteHandler($repository, $this->createStub(ConfigManager::class));
        $app = $this->httpApplication($handler, $url, $scriptName);
        (new SiteServiceProvider($app))->boot();

        self::assertSame($lookups, $actualLookups);
        self::assertSame($site, $handler->getCurrentSite());
    }

    public static function registeredHosts(): array
    {
        return [
            'standard HTTPS' => [
                'https://example.test/',
                '/index.php',
                [
                    'example.test',
                ],
            ],
            'fallback to installed hostname' => [
                'https://example.test:8443/',
                '/index.php',
                [
                    'example.test:8443',
                    'example.test',
                ],
            ],
            'keep explicit port registration' => [
                'https://example.test:8443/',
                '/index.php',
                [
                    'example.test:8443',
                ],
            ],
            'keep subdirectory during fallback' => [
                'https://example.test:8443/xe/',
                '/xe/index.php',
                [
                    'example.test:8443/xe',
                    'example.test/xe',
                ],
            ],
        ];
    }

    public function test_unknown_host_returns_404_on_boot(): void
    {
        $repository = $this->createStub(SiteRepository::class);
        $repository->method('findBy')->willReturn(null);
        $handler = new SiteHandler($repository, $this->createStub(ConfigManager::class));
        $app = $this->httpApplication($handler, 'https://unknown.test:8443/', '/index.php');

        try {
            (new SiteServiceProvider($app))->boot();

            self::fail('An unregistered hostname must stop the request.');
        } catch (NotFoundHttpException $error) {
            self::assertSame(Response::HTTP_NOT_FOUND, $error->getStatusCode());
            self::assertNull($handler->getCurrentSite());
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    private function httpApplication(
        SiteHandler $handler,
        string $url,
        string $scriptName,
    ): Application {
        $app = $this->getMockBuilder(Application::class)
            ->setConstructorArgs([dirname(__DIR__, 3)])
            ->onlyMethods(['runningInConsole'])
            ->getMock();

        $app->expects(self::once())
            ->method('runningInConsole')
            ->willReturn(false);

        $app->instance('request', Request::create(
            $url,
            server: [
                'SCRIPT_NAME' => $scriptName,
                'SCRIPT_FILENAME' => '/var/www'.$scriptName,
            ],
        ));

        $app->instance(SiteHandler::class, $handler);

        return $app;
    }
}
