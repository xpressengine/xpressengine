<?php

/**
 * Class CoreUpdateLockTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Console\Commands\Operation\OperationResetCommand;
use App\Console\Commands\XeUpdateCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Foundation\Operator;

/**
 * Class CoreUpdateLockTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CoreUpdateLockTest extends TestCase
{
    public function test_interrupted_update_requires_owner_safe_recovery_before_retry(): void
    {
        $app = $this->app;
        $storage = $app->storagePath();

        $directory = sys_get_temp_dir().'/xe-core-lock-'.bin2hex(random_bytes(8));

        mkdir($directory.'/app', 0700, true);
        mkdir($directory.'/logs', 0700);

        $app->useStoragePath($directory);

        $lock = fopen($directory.'/app/core-update.lock', 'w+');

        try {
            $operator = new Operator($directory.'/app/operations.json');
            $operator->setCoreMode()->expiresAt('2000-01-01 00:00:00');

            $lease = $operator->startProcess();

            $operator->lock();

            fclose($lease);

            $command = $app->make(XeUpdateCommand::class, ['operator' => $operator]);
            $command->setLaravel($app);
            $tester = new CommandTester($command);

            // Stop at version validation, before any project or database changes.
            $arguments = [
                'version' => '99.0.0',
                '--skip-download' => true,
            ];

            $this->assertSame(1, $tester->execute($arguments));
            $this->assertTrue($operator->isLocked());

            $this->assertTrue(flock($lock, LOCK_EX | LOCK_NB));

            fwrite($lock, $operator->getId());

            fflush($lock);

            $this->assertSame(1, $tester->execute($arguments));
            $this->assertStringContainsString('Another core update', $tester->getDisplay());
            $this->assertTrue($operator->isLocked());

            flock($lock, LOCK_UN);

            $this->assertSame(1, $tester->execute($arguments));
            $this->assertStringContainsString('xe:operation:status', $tester->getDisplay());
            $this->assertTrue($operator->isLocked());

            $reset = new OperationResetCommand();
            $reset->setLaravel($app);
            $recovery = new CommandTester($reset);

            // Explicit construction avoids resolving the production singleton path.
            $app->instance(Operator::class, $operator);

            $this->assertSame(0, $recovery->execute([
                'id' => $operator->getId(),
                '--force' => true,
            ]));

            $this->assertFalse($operator->isLocked());
            $this->assertSame(1, $tester->execute($arguments));

            $this->assertStringContainsString(
                '--skip-download requires',
                $tester->getDisplay(),
            );

            $this->assertSame(1, $tester->execute(['--skip-download' => true]));
            $this->assertStringContainsString('Cannot update without a recorded installed version.', $tester->getDisplay());
            $this->assertFalse($operator->isLocked());
        } finally {
            fclose($lock);

            $app->useStoragePath($storage);

            app('files')->deleteDirectory($directory);
        }
    }
}
