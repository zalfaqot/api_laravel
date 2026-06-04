<?php

namespace App\Jobs;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class BatchLogJob extends Job
{
    // public function handle()
    // {
    //     $batchSize = 200; // 🔥 bisa tuning 100–1000

    //     $logs = [];

    //     for ($i = 0; $i < $batchSize; $i++) {
    //         $data = Redis::lpop('logs:buffer');
    //         if (!$data) break;

    //         $logs[] = json_decode($data, true);
    //     }

    //     if (count($logs) > 0) {
    //         DB::table('sit.access_logs')->insert($logs);
    //     }
    // }

    public function handle()
    {
        $queueSize = Redis::llen('logs:buffer');

        if ($queueSize >= 1000) {
            $batchSize = 500;
        } elseif ($queueSize >= 200) {
            $batchSize = 300;
        } else {
            $batchSize = 100;
        }

        $logs = [];

        for ($i = 0; $i < $batchSize; $i++) {
            $data = Redis::lpop('logs:buffer');
            if (!$data) break;

            $logs[] = json_decode($data, true);
        }

        if (!empty($logs)) {
            DB::table('sit.access_logs')->insert($logs);
        }
    }
}