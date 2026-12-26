<?php

namespace Tests\Feature;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Connection;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class QueueBatchRetryTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.batch_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'batch_test',
            'queue.batching.database' => 'batch_test',
            'queue.failed.database' => 'batch_test',
        ]);

        $this->db = DB::connection('batch_test');
    }

    public function test_failed_batch_job_is_requeued_and_completes(): void
    {
        $this->createFailures('uuid TEXT UNIQUE NOT NULL,');
        $this->db->statement(
            'CREATE TABLE jobs (
            id INTEGER PRIMARY KEY,
            queue TEXT,
            payload TEXT,
            attempts INTEGER,
            reserved_at INTEGER,
            available_at INTEGER,
            created_at INTEGER
        )',
        );

        $this->db->statement(
            'CREATE TABLE job_batches (
            id TEXT PRIMARY KEY,
            name TEXT,
            total_jobs INTEGER,
            pending_jobs INTEGER,
            failed_jobs INTEGER,
            failed_job_ids TEXT,
            options TEXT,
            cancelled_at INTEGER,
            created_at INTEGER,
            finished_at INTEGER
        )',
        );

        $batch = Bus::batch([new FailOnceBatchJob()])
            ->allowFailures()
            ->dispatch();

        $workerOptions = [
            '--once' => true,
            '--tries' => 1,
        ];

        Artisan::call('queue:work', $workerOptions);

        $this->assertSame(
            [$this->db->table('failed_jobs')->value('uuid')],
            $batch->fresh()->failedJobIds,
        );

        Artisan::call(
            'queue:retry-batch',
            [
                'id' => [
                    $batch->id,
                ],
            ],
        );

        $this->assertSame(1, $this->db->table('jobs')->count());
        $this->assertSame(0, $this->db->table('failed_jobs')->count());

        Artisan::call('queue:work', $workerOptions);

        $completedBatch = $batch->fresh();

        $this->assertSame(0, $completedBatch->pendingJobs);
        $this->assertSame([], $completedBatch->failedJobIds);
    }

    public function test_retries_numeric_and_uuid_failures_separately(): void
    {
        $this->createFailures('uuid TEXT UNIQUE,');
        $provider = app('queue.failer');

        $legacyUuid = (string)Str::uuid();
        $this->db->table('failed_jobs')->insert([
            'queue' => 'old',
            'payload' => json_encode(['uuid' => $legacyUuid]),
        ]);

        $newUuid = (string)Str::uuid();
        $provider->log(
            'database',
            'new',
            json_encode(['uuid' => $newUuid]),
            new RuntimeException(),
        );

        $this->assertSame([$newUuid, 1], $provider->ids());
        $this->assertSame([1], $provider->ids('old'));
        $this->assertSame([$newUuid, 1], array_column($provider->all(), 'id'));
        $this->assertSame(1, $provider->find('1')->id);
        $this->assertSame(1, $provider->find($legacyUuid)->id);

        $this->assertTrue($provider->forget($legacyUuid));
        $this->assertSame([$newUuid], $provider->ids());
    }

    public function test_numeric_table_supports_lookup_and_removal(): void
    {
        $this->createFailures('');

        $provider = app('queue.failer');
        $uuid = (string)Str::uuid();

        $id = $provider->log(
            'database',
            'old',
            json_encode(['uuid' => $uuid]),
            new RuntimeException(),
        );

        $this->assertSame($id, $provider->find($uuid)->id);
        $this->assertTrue($provider->forget((string)$id));
        $this->assertSame([], $provider->ids());
    }

    private function createFailures(string $uuidColumn): void
    {
        $this->db->statement(
            "CREATE TABLE failed_jobs (id INTEGER PRIMARY KEY, {$uuidColumn}
            connection TEXT, queue TEXT, payload TEXT, exception TEXT, failed_at TEXT)",
        );
    }
}

final class FailOnceBatchJob implements ShouldQueue
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;

    public function handle(): void
    {
        if ($this->batch()->failedJobs === 0) {
            throw new RuntimeException('First attempt');
        }
    }
}
