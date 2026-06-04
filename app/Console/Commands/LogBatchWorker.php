<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class LogBatchWorker extends Command
{
    protected $signature = 'log:worker';
    protected $description = 'Process batch logs from Redis';

    public function handle()
    {
        $this->info("Log worker started...");

        while (true) {
            try {
                app(\App\Jobs\BatchLogJob::class)->handle();
            } catch (\Exception $e) {
                // jangan pakai Log kalau permission masih bermasalah
                echo "ERROR: ".$e->getMessage()."\n";
            }

            sleep(60);
        }
    }
}