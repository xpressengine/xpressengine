<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Xpressengine\Foundation\Operator;

class OperationLog extends Command
{
    protected $signature = 'xe:operation:log {id? : Expected current operation ID}';

    protected $description = 'Read the current operation log as masked text';

    public function handle(Operator $operator): int
    {
        $status = $operator->status();
        if ($status['diagnostic']) {
            $this->error($status['recovery_reason']);
            return self::FAILURE;
        }

        $log = $operator->readLog($this->argument('id') ?? $status['id'], storage_path());
        if ($log['error'] !== null) {
            $this->error($log['error']);
            return self::FAILURE;
        }
        if ($log['truncated']) {
            $this->warn('Showing the final 256 KiB (first partial line omitted). The original log is unchanged.');
        }
        $this->output->writeln($log['text'], OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
