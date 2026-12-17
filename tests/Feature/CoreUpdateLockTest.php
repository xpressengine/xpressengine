<?php

namespace Tests\Feature;

use App\Console\Commands\XeUpdate;
use Illuminate\Foundation\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Foundation\Operator;

class CoreUpdateLockTest extends TestCase
{
    public function testOnlyAnInterruptedMatchingCoreUpdateCanBeReclaimed(): void
    {
        /** @var Application $app */
        $app = $this->app;
        $storage = $app->storagePath();
        $directory = sys_get_temp_dir().'/xe-core-lock-'.bin2hex(random_bytes(8));
        mkdir($directory.'/app', 0700, true);
        mkdir($directory.'/logs', 0700);
        $app->useStoragePath($directory);
        $lock = fopen($directory.'/app/core-update.lock', 'w+');

        try {
            $operator = new Operator($directory.'/app/operations.json');
            $operator->setCoreMode();
            $operator->lock();
            $command = $app->make(XeUpdate::class, ['operator' => $operator]);
            $command->setLaravel($app);
            $tester = new CommandTester($command);
            // Stop at version validation, before any project or database changes.
            $arguments = ['version' => '99.0.0', '--skip-download' => true];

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
            $this->assertStringContainsString('--skip-download requires', $tester->getDisplay());
            $this->assertFalse($operator->isLocked());
        } finally {
            fclose($lock);
            $app->useStoragePath($storage);
            app('files')->deleteDirectory($directory);
        }
    }
}
