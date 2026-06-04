<?php

namespace App\Jobs;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CacheProductPageJob extends Job
{
    protected $page;

    public function __construct($page)
    {
        $this->page = $page;
    }

    public function handle()
    {
        try {
                \Log::info("JOB JALAN PAGE: " . $this->page);

                $cacheKey = "products:list:page:{$this->page}";

                $perPage = 100;
                $page = $this->page;

                // ambil total data
                $total = DB::table('mstprod')->count();

                // ambil data per halaman
                $items = DB::table('mstprod')
                    ->offset(($page - 1) * $perPage)
                    ->limit($perPage)
                    ->get();

                // format seperti pagination
                $data = [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => ceil($total / $perPage),
                    'data' => $items,
                ];

                Cache::put($cacheKey, $data, 60);

                Cache::forget("products:loading:{$this->page}");

            } catch (\Exception $e) {
                \Log::error("JOB ERROR: " . $e->getMessage());
            }
    }
}