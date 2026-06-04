<?php

namespace App\Jobs;

use Illuminate\Support\Facades\DB;
use DateTime;

class LogAccessJob extends Job
{
    protected $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function handle()
    {
        //\Log::info('JOB LOG JALAN');

        DB::table('sit.access_logs')->insert([
            'path'    => $this->data['path'],
            'ip'      => $this->data['ip'],
            'method'  => $this->data['method'],
            'request' => $this->data['request'],
            'respond' => $this->data['response'],
            'time'    => $this->data['time'],
            'waktu'   => $this->data['duration'],
        ]);
    }
}