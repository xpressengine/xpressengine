<?php

/**
 * Class CredentialTraceTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\User;

use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Session\Session;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SensitiveParameterValue;
use Throwable;
use Xpressengine\User\Guard;
use Xpressengine\User\PasswordValidator;

/**
 * Class CredentialTraceTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class CredentialTraceTest extends TestCase
{
    public function test_both_frames_hide_only_the_password(): void
    {
        $validator = new class($this->createStub(Application::class)) extends PasswordValidator
        {
            public function getRule($level)
            {
                return 'min:8|unknown';
            }
        };

        $password = bin2hex(random_bytes(16));

        try {
            $validator->handle($password, 'strict');

            self::fail('Expected an unknown password rule to fail.');
        } catch (InvalidArgumentException $exception) {
            $trace = $exception->getTrace();

            self::assertSame('doRequiresRule', $trace[0]['function']);
            self::assertSame('Unknown', $trace[0]['args'][0]);
            self::assertInstanceOf(SensitiveParameterValue::class, $trace[0]['args'][1]);
            self::assertSame('handle', $trace[1]['function']);
            self::assertInstanceOf(SensitiveParameterValue::class, $trace[1]['args'][0]);
            self::assertSame('strict', $trace[1]['args'][1]);
            $this->assertSecretAbsent($exception, $password);
        }
    }

    public function test_session_failure_hides_admin_credentials(): void
    {
        $session = $this->createStub(Session::class);
        $session->method('get')->willReturnCallback(static function () {
            throw new RuntimeException('Session unavailable');
        });

        $guard = new Guard(
            'xe',
            $this->createStub(UserProvider::class),
            $session,
            [
                'session' => 'auth.admin',
                'expire' => 30,
            ],
        );

        $password = bin2hex(random_bytes(16));

        try {
            $guard->attemptAdminAuth(['password' => $password]);

            self::fail('Expected the session lookup to fail.');
        } catch (RuntimeException $exception) {
            $trace = $exception->getTrace();
            $frames = array_column($trace, 'args', 'function');

            self::assertInstanceOf(
                SensitiveParameterValue::class,
                $frames['attemptAdminAuth'][0],
            );
            self::assertTrue($frames['checkAdminAuth'][0]);
            $this->assertSecretAbsent($exception, $password);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        ini_set('zend.exception_ignore_args', '0');
    }

    private function assertSecretAbsent(Throwable $exception, string $password): void
    {
        self::assertStringNotContainsString($password, $exception->getTraceAsString());

        $trace = $exception->getTrace();

        array_walk_recursive($trace, static function ($value) use ($password): void {
            if (is_string($value)) {
                self::assertStringNotContainsString($password, $value);
            }
        });
    }
}
