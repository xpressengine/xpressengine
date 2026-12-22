<?php

namespace Xpressengine\Tests\Foundation;

use PHPUnit\Framework\TestCase;
use Xpressengine\Foundation\Operator;

class OperatorTest extends TestCase
{
    private $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = tempnam(sys_get_temp_dir(), 'xe-operation-');
    }

    protected function tearDown(): void
    {
        unlink($this->path);
        parent::tearDown();
    }

    public function testQueuedPluginDoesNotExposePreviousResultsOrOverwriteCoreHistory()
    {
        $core = [
            'status' => 'succeed',
            'version' => '3.1.3',
            'log' => 'logs/core.log',
            'completed_at' => '2022-04-06 12:00:00',
        ];
        file_put_contents($this->path, json_encode([
            'type' => 'core',
            'lock' => false,
            'operations' => [
                'core' => $core,
                'plugin' => [
                    'status' => 'failed',
                    'log' => 'logs/old.log',
                    'completed_at' => '2022-04-05 12:00:00',
                    'todo' => ['install' => ['old' => '1.0']],
                    'failed' => ['install' => ['old']],
                ],
            ],
        ]));

        $operator = new Operator($this->path);
        $operator->setPluginMode(false)->save();
        $operator->load();
        $this->assertTrue($operator->isReady());
        $this->assertTrue($operator->isInProgress());
        $this->assertNull($operator->getLogFile());
        $this->assertNull($operator->getCompletedAt());
        $this->assertSame([], $operator->getInstall());
        $this->assertSame([], $operator->getFailed());

        $operator->running()->log('logs/plugin.log')->install('new', '2.0');
        $operator->lock();
        $running = new Operator($this->path);
        $this->assertTrue($running->isRunning());
        $this->assertTrue($running->isLocked());
        $this->assertSame('logs/plugin.log', $running->getLogFile());
        $this->assertSame(['new' => '2.0'], $running->getInstall());

        $operator->succeed();
        $operator->unlock();
        $running->load();
        $this->assertTrue($running->isSucceed());
        $this->assertFalse($running->isLocked());
        $this->assertFalse($running->isInProgress());
        $this->assertNotNull($running->getCompletedAt());
        $this->assertSame($core, $running->getOperation(Operator::TYPE_CORE)->toArray());
    }

    public function testUnfinishedAndExpiredOperationsAreReleasedWithDistinctResults()
    {
        $operator = new Operator($this->path);
        $operator->setPrivateMode()->lock();
        $operator->unlock();
        $operator->load();
        $this->assertTrue($operator->isPrivate());
        $this->assertTrue($operator->isFailed());
        $this->assertNotNull($operator->getCompletedAt());

        $operator->setCoreMode()->lock();
        $operator->expiresAt('2000-01-01 00:00:00');
        $operator->unlock();
        $operator->load();
        $this->assertTrue($operator->isExpired());
        $this->assertFalse($operator->isLocked());
        $this->assertNotNull($operator->getCompletedAt());
    }

    public function testStaleWriterCannotReplaceAnotherCommandsLock()
    {
        $first = new Operator($this->path);
        $second = new Operator($this->path);
        $first->setCoreMode()->lock();

        try {
            $second->setPluginMode()->lock();
            $this->fail('A competing command acquired the lock.');
        } catch (\RuntimeException $e) {
            $second->load();
            $this->assertTrue($second->isCore());
            $this->assertTrue($second->isLocked());
        }
    }
}
