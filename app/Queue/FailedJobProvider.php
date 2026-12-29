<?php

namespace App\Queue;

use Illuminate\Database\Connection;
use Illuminate\Queue\Failed\DatabaseFailedJobProvider;
use Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider;
use Illuminate\Support\Str;

class FailedJobProvider extends DatabaseUuidFailedJobProvider
{
    private ?bool $hasUuid = null;

    public function log($connection, $queue, $payload, $exception)
    {
        if ($this->hasUuid()) {
            return parent::log($connection, $queue, $payload, $exception);
        }

        $legacy = new DatabaseFailedJobProvider(
            $this->resolver,
            $this->database,
            $this->table,
        );

        return $legacy->log($connection, $queue, $payload, $exception);
    }

    public function ids($queue = null)
    {
        return $this->getTable()
            ->when($queue !== null, fn ($query) => $query->where('queue', $queue))
            ->orderByDesc('id')
            ->get($this->hasUuid() ? ['id', 'uuid'] : ['id'])
            ->map(fn ($job) => $job->uuid ?? $job->id)
            ->all();
    }

    public function all()
    {
        return $this->getTable()
            ->orderByDesc('id')
            ->get()
            ->map(function ($job) {
                $job->id = $job->uuid ?? $job->id;
                unset($job->uuid);

                return $job;
            })
            ->all();
    }

    public function find($id)
    {
        if ($this->hasUuid() && Str::isUuid($id) && ($job = parent::find($id))) {
            return $job;
        }

        $job = $this->legacyJob($id);

        if ($job) {
            unset($job->uuid);
        }

        return $job;
    }

    public function forget($id)
    {
        if ($this->hasUuid() && Str::isUuid($id) && parent::forget($id)) {
            return true;
        }

        $job = $this->legacyJob($id);

        return $job && $this->getTable()->where('id', $job->id)->delete() > 0;
    }

    private function hasUuid(): bool
    {
        if ($this->hasUuid === null) {
            /** @var Connection $connection */
            $connection = $this->resolver->connection($this->database);
            $this->hasUuid = $connection->getSchemaBuilder()->hasColumn($this->table, 'uuid');
        }

        return $this->hasUuid;
    }

    private function legacyJob($id): ?object
    {
        $query = $this->getTable()
            ->when($this->hasUuid(), fn ($query) => $query->whereNull('uuid'));

        if (ctype_digit((string) $id)) {
            return $query->find($id);
        }

        // Batches retain the payload UUID even when the old store only recorded a numeric ID.
        if (Str::isUuid($id)) {
            foreach ($query->where('payload', 'like', "%{$id}%")->cursor() as $job) {
                if ((json_decode($job->payload, true)['uuid'] ?? null) === $id) {
                    return $job;
                }
            }
        }

        return null;
    }
}
