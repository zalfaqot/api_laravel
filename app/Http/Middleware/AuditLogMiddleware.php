<?php

namespace App\Http\Middleware;

use Closure;
use App\Jobs\LogAccessJob;
use Illuminate\Support\Facades\Redis;

class AuditLogMiddleware
{
    public function handle($request, Closure $next)
    {
        $start = microtime(true);

        $response = $next($request);

        try {

            //job 1 persatu
            // app('queue')->push(new \App\Jobs\LogAccessJob([
            //     'path'    => $request->path(),
            //     'method'  => $request->method(),
            //     'ip'      => $request->ip(),
            //     'request' => json_encode($request->all()),
            //     'response'=> method_exists($response, 'getContent') ? $response->getContent() : null,
            //     'time'    => date('Y-m-d H:i:s'),
            //     'duration'=> round((microtime(true) - $start) * 1000) . ' ms'
            // ]));

            //job ganungan 10x
            $log = [
                'path'    => $request->path(),
                'method'  => $request->method(),
                'ip'      => $request->ip(),
                'request' => json_encode($request->all()),
                'respond' => method_exists($response, 'getContent') ? $response->getContent() : null,
                'time'    => date('Y-m-d H:i:s'),
                'waktu'   => round((microtime(true) - $start) * 1000) . ' ms'
            ];

            // 🔥 masuk ke Redis list
            Redis::rpush('logs:buffer', json_encode($log));
            
        } catch (\Exception $e) {
            // jangan ganggu response utama
        }

        return $response;
    }
}