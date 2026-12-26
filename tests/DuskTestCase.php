<?php

/**
 * Class DuskTestCase
 *
 * @category    Tests
 * @package     Tests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;

/**
 * Class DuskTestCase
 *
 * @category    Tests
 * @package     Tests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class DuskTestCase extends BaseTestCase
{
    use CreatesApplication;

    private const string DEFAULT_DUSK_HUB = 'http://127.0.0.1:9515';

    /**
     * @var array{
     *     site: string,
     *     url: string,
     *     database_host: string,
     *     database_port: int,
     *     database_name: string,
     *     database_user_name: string,
     *     database_password: string,
     *     admin_email: string,
     *     admin_login_id: string,
     *     admin_display_name: string,
     *     admin_password: string,
     * }
     */
    protected static array $browserSettings;

    /**
     * Browser installation tests may run only against an explicitly owned disposable site.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        $manifest = getenv('XE_BROWSER_TEST_CONFIG');

        if (! $manifest || ! is_file($manifest)) {
            throw new RuntimeException(
                'Set XE_BROWSER_TEST_CONFIG to an owned disposable browser installation manifest.',
            );
        }

        $settings = json_decode(
            file_get_contents($manifest),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $site = realpath($settings['site']);
        $work = realpath(dirname($manifest));

        if (
            ! $site
            || ! $work
            || $site !== realpath(dirname(__DIR__))
            || ! str_starts_with($site, $work.DIRECTORY_SEPARATOR)
            || ! is_file($site.'/.xe-local-validation')
            || parse_url($settings['url'], PHP_URL_SCHEME) !== 'http'
            || ! in_array(
                parse_url($settings['url'], PHP_URL_HOST),
                ['127.0.0.1', '::1'],
                true,
            )
            || ! in_array($settings['database_host'], ['127.0.0.1', '::1'], true)
        ) {
            throw new RuntimeException(
                'Refusing browser installation outside an owned loopback test site.',
            );
        }

        static::$browserSettings = $settings;

        $startDriver = getenv('DUSK_STARTDRIVER');

        if ($startDriver === false || filter_var($startDriver, FILTER_VALIDATE_BOOL)) {
            if ($binary = getenv('DUSK_CHROMEDRIVER')) {
                static::useChromedriver($binary);
            }

            $port = parse_url(self::hubUrl(), PHP_URL_PORT) ?? 9_515;
            static::startChromeDriver(['--port='.$port]);

            if (! static::$chromeProcess->waitUntil(
                static fn (string $_type, string $output): bool => str_contains(
                    $output,
                    'ChromeDriver was started successfully',
                ),
            )) {
                throw new RuntimeException('ChromeDriver did not become ready.');
            }
        }
    }

    protected function baseUrl(): string
    {
        return static::$browserSettings['url'];
    }

    /**
     * Headless options apply to both locally started and externally managed WebDriver.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions())->addArguments([
            '--no-sandbox',
            '--disable-gpu',
            '--headless=new',
            '--window-size=1440,1000',
        ]);

        if ($binary = getenv('DUSK_CHROME_BINARY')) {
            $options->setBinary($binary);
        }

        return RemoteWebDriver::create(
            self::hubUrl(),
            DesiredCapabilities::chrome()
                ->setCapability(ChromeOptions::CAPABILITY, $options)
                ->setCapability(
                    'goog:loggingPrefs',
                    [
                        'browser' => 'ALL',
                        'performance' => 'ALL',
                    ],
                ),
        );
    }

    private static function hubUrl(): string
    {
        return getenv('DUSK_HUB') ?: self::DEFAULT_DUSK_HUB;
    }
}
