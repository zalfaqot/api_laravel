<?php

namespace App\Jobs;

class ProcessJob extends Job
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function handle()
    {
        sleep(3);
        \Log::info('Job selesai', $this->data);
    }
}
