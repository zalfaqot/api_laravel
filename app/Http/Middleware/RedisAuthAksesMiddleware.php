<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Cache;

class RedisAuthAksesMiddleware
{
    public function handle($request, Closure $next, $modul = null, $aksi = null)
    {
        // 🔐 ambil token
        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error'=>'Unauthorized','code'=>401], 401);
        }

        $token = str_replace('Bearer ', '', $authHeader);

        // 🔥 ambil session dari Redis
        $session = Cache::get("token:$token");

        if (!$session) {
            return response()->json(['error'=>'Token invalid','code'=>401], 401);
        }

        // 🔥 inject ke request
        $request->attributes->add($session);

        // 🔥 BYPASS SUPERUSER
        if (($session['superuser'] ?? false) === true) {
            // optional: refresh TTL
            Cache::put("token:$token", $session, 86400);
            return $next($request);
        }

        // 🔒 kalau tidak butuh akses (hanya auth)
        if (!$modul || !$aksi) {
            return $next($request);
        }

        $akses = $session['akses'] ?? [];

        // ❌ tidak ada modul
        if (!isset($akses[$modul])) {
            return response()->json(['error'=>'Forbidden','code'=>403], 403);
        }

        // ✅ FULL override
        if ($akses[$modul]['full'] === 'Y') {
            return $next($request);
        }

        // ❌ tidak punya akses
        if (($akses[$modul][$aksi] ?? 'N') !== 'Y') {
            return response()->json(['error'=>'Forbidden','code'=>403], 403);
        }

        // 🔁 refresh TTL
        Cache::put("token:$token", $session, 86400);

        return $next($request);
    }
}