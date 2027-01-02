<?php

/**
 * Class InstallPermissionTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\Console\Commands\XeInstallCommand;
use Illuminate\Config\Repository;
use Illuminate\Console\OutputStyle;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Xpressengine\Foundation\Application;

/**
 * Class InstallPermissionTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstallPermissionTest extends TestCase
{
    #[DataProvider('permissionPrompts')]
    public function test_validates_both_prompts_before_chmod(
        string $method,
        string $directory,
        string $answer,
        int $expected,
    ): void {
        $root = sys_get_temp_dir().'/xe-install-permission-'.bin2hex(random_bytes(8));
        $files = new Filesystem;
        $files->makeDirectory($root.'/'.$directory.'/nested', 0700, true);
        $manifest = $root.'/'.$directory.'/nested/plugins.php';
        file_put_contents($manifest, '');
        chmod($manifest, 0777);

        $previous = Container::getInstance();
        $app = new Application($root);
        $app->instance('config', new Repository);

        $command = new XeInstallCommand($files);
        $command->setLaravel($app);

        $input = new ArrayInput([]);
        $output = new BufferedOutput;
        $stream = fopen('php://memory', 'r+');
        $inputs = $answer === 'invalid' ? [
            '888',
            '999',
            '1755',
            '07777',
            'abc',
            '755 --reference=/tmp',
            '755; touch '.$root.'/injected',
            '0755',
        ] : [$answer];

        fwrite($stream, implode("\n", $inputs)."\n");

        rewind($stream);

        $input->setStream($stream);
        $command->setInput($input);
        $command->setOutput(new OutputStyle($input, $output));

        try {
            (new ReflectionMethod(XeInstallCommand::class, $method))->invoke($command);

            clearstatcache();

            $this->assertSame($expected, fileperms($root.'/'.$directory) & 0777);
            $this->assertSame($expected, fileperms($root.'/'.$directory.'/nested') & 0777);
            $this->assertFileDoesNotExist($root.'/injected');

            if ($directory === 'bootstrap/cache') {
                $this->assertSame($expected & 0666, fileperms($manifest) & 0777);
            }

            if ($answer === 'invalid') {
                $this->assertSame(
                    7,
                    substr_count($output->fetch(), 'Invalid value for directory.permission.'),
                );
            }
        } finally {
            fclose($stream);

            Container::setInstance($previous);

            $files->deleteDirectory($root);
        }
    }

    public function test_installed_auth_config_contains_only_a_password_digest(): void
    {
        $root = sys_get_temp_dir().'/xe-install-auth-'.bin2hex(random_bytes(8));
        $files = new Filesystem;
        $previous = Container::getInstance();
        $app = new Application($root);
        $config = new Repository(['app' => ['env' => 'testing']]);
        $app->instance('config', $config);
        $command = new XeInstallCommand($files);
        $command->setLaravel($app);
        $resolve = new ReflectionMethod($command, 'administratorAuthHash');
        $write = new ReflectionMethod($command, 'writeAdministratorAuthConfig');
        $account = bin2hex(random_bytes(16));
        $secondary = bin2hex(random_bytes(16));

        try {
            foreach ([null, password_hash($secondary, PASSWORD_BCRYPT, ['cost' => 4])] as $hash) {
                $config->set('auth.admin.password_hash', $hash);
                $write->invoke($command, $resolve->invoke($command, $account));
                $path = $root.'/config/testing/auth.php';
                $contents = $files->get($path);
                self::assertFalse(str_contains($contents, $account));
                self::assertFalse(str_contains($contents, $secondary));
                $admin = (require $path)['admin'];
                self::assertFalse(array_key_exists('password', $admin));
                self::assertSame($hash === null, password_verify($account, $admin['password_hash']));
                self::assertSame($hash !== null, password_verify($secondary, $admin['password_hash']));
            }

            $config->set('auth.admin.password_hash', 'not-a-hash');
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('Invalid administrator authentication hash.');
            $resolve->invoke($command, $account);
        } finally {
            Container::setInstance($previous);
            $files->deleteDirectory($root);
        }
    }

    public function test_config_round_trips_quoted_and_nested_values(): void
    {
        $command = new XeInstallCommand(new Filesystem);
        $settings = [
            "quoted'key" => [
                0 => "line one\nline two",
                'password' => "backslash\\ and ' quote",
                'enabled' => false,
                'unset' => null,
            ],
        ];

        $contents = (new ReflectionMethod(XeInstallCommand::class, 'buildConfigFileContents'))
            ->invoke($command, $settings);

        $path = tempnam(sys_get_temp_dir(), 'xe-install-config-');

        try {
            file_put_contents($path, $contents);

            $this->assertSame($settings, require $path);
        } finally {
            unlink($path);
        }
    }

    public static function permissionPrompts(): array
    {
        $cases = [];

        foreach ([
            'applyStorageDirectoryPermission' => 'storage',
            'applyBootstrapCacheDirectoryPermission' => 'bootstrap/cache',
        ] as $method => $directory) {
            foreach ([
                '755' => 0755,
                '0755' => 0755,
                '' => $directory === 'bootstrap/cache' ? 0700 : 0707,
                '0777' => $directory === 'bootstrap/cache' ? 0775 : 0777,
                'invalid' => 0755,
            ] as $answer => $expected) {
                $cases[$method.':'.$answer] = [
                    $method,
                    $directory,
                    (string) $answer,
                    $expected,
                ];
            }
        }

        return $cases;
    }
}
