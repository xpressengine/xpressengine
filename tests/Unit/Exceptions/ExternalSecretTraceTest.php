<?php

/**
 * Class ExternalSecretTraceTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Console\Commands\XeInstallCommand;
use Illuminate\Console\OutputStyle;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;
use SensitiveParameterValue;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;
use TypeError;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Plugin\Composer\Composer;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class ExternalSecretTraceTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ExternalSecretTraceTest extends TestCase
{
    public function test_recaptcha_trace_keeps_public_inputs(): void
    {
        $request = new Request;
        $secret = 'trace-recaptcha-'.bin2hex(random_bytes(8));

        $arguments = [
            'public-site-key',
            $secret,
            $request,
            null,
        ];

        try {
            // Force a type error at the last required argument, before any external call.
            new GoogleRecaptcha(...$arguments);

            self::fail('Expected the missing frontend handler to be rejected.');
        } catch (TypeError $error) {
            $args = $error->getTrace()[0]['args'];

            self::assertSame('public-site-key', $args[0]);
            self::assertInstanceOf(SensitiveParameterValue::class, $args[1]);
            self::assertSame($secret, $args[1]->getValue());
            self::assertSame($request, $args[2]);
            $this->assertSecretAbsent($error, $secret);
        }
    }

    public function test_composer_type_error_hides_token(): void
    {
        $secret = 'trace-composer-'.bin2hex(random_bytes(8));
        $token = [$secret];
        $arguments = [$token];

        try {
            Composer::setPackagistToken(...$arguments);

            self::fail('Expected a non-string repository token to be rejected.');
        } catch (TypeError $error) {
            $argument = $error->getTrace()[0]['args'][0];

            self::assertInstanceOf(SensitiveParameterValue::class, $argument);
            self::assertSame($token, $argument->getValue());
            $this->assertSecretAbsent($error, $secret);
        }
    }

    public function test_search_trace_keeps_filters_but_hides_token(): void
    {
        $token = 'trace-search-'.bin2hex(random_bytes(8));

        try {
            $this->unavailableStore()
                ->search(
                    [
                        'query' => 'calendar',
                        'site_token' => $token,
                    ],
                    2,
                );

            self::fail('Expected the store URL to fail.');
        } catch (RuntimeException $error) {
            $args = array_column($error->getTrace(), 'args', 'function');

            self::assertSame('calendar', $args['search'][0]['query']);
            self::assertSame(2, $args['search'][1]);
            self::assertSame('calendar', $args['request'][1]['q']);

            foreach ([$args['search'][0], $args['request'][1]] as $filters) {
                self::assertInstanceOf(
                    SensitiveParameterValue::class,
                    $filters['site_token'],
                );
                self::assertSame($token, $filters['site_token']->getValue());
            }

            $this->assertSecretAbsent($error, $token);
        }
    }

    public function test_both_purchase_frames_hide_site_token(): void
    {
        $token = 'trace-purchase-'.bin2hex(random_bytes(8));

        try {
            $this->unavailableStore()->purchased($token);

            self::fail('Expected the store URL to fail.');
        } catch (RuntimeException $error) {
            $args = array_column($error->getTrace(), 'args', 'function');

            self::assertSame('plugins/purchased', $args['request'][0]);

            foreach ([$args['purchased'][0], $args['request'][1]['site_token']] as $argument) {
                self::assertInstanceOf(SensitiveParameterValue::class, $argument);
                self::assertSame($token, $argument->getValue());
            }

            $this->assertSecretAbsent($error, $token);
        }
    }

    public function test_cancelled_db_prompt_hides_only_password(): void
    {
        $input = new ArrayInput([]);
        $input->setInteractive(false);

        $command = new XeInstallCommand(new Filesystem);
        $command->setInput($input);
        $command->setOutput(new OutputStyle($input, new BufferedOutput));

        $ask = (new ReflectionMethod($command, 'askDatabasePassword'))->getClosure($command);
        $password = 'trace-database-'.bin2hex(random_bytes(8));

        try {
            $ask($password);

            self::fail('Expected the noninteractive prompt to stop.');
        } catch (MissingInputException $error) {
            $args = array_column($error->getTrace(), 'args', 'function');

            self::assertSame('database password', $args['secretDefault'][0]);
            self::assertFalse($args['secretDefault'][1]);

            foreach ([$args['askDatabasePassword'][0], $args['secretDefault'][2]] as $argument) {
                self::assertInstanceOf(SensitiveParameterValue::class, $argument);
                self::assertSame($password, $argument->getValue());
            }

            $this->assertSecretAbsent($error, $password);
        }
    }

    protected function setUp(): void
    {
        ini_set('zend.exception_ignore_args', '0');
    }

    private function unavailableStore(): PluginProvider
    {
        return new PluginProvider(
            new class
            {
                public function __toString(): string
                {
                    throw new RuntimeException('Stop before HTTP transport.');
                }
            },
        );
    }

    private function assertSecretAbsent(Throwable $error, string $secret): void
    {
        self::assertStringNotContainsString($secret, $error->getTraceAsString());

        $trace = $error->getTrace();

        array_walk_recursive($trace, static function (mixed $value) use ($secret): void {
            if (is_string($value)) {
                self::assertStringNotContainsString($secret, $value);
            }
        });
    }
}
