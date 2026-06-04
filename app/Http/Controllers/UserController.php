<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Traits\ApiResponser;
use Illuminate\Support\Str;
use DateTime;
use DateInterval;

class UserController extends Controller
{
    use ApiResponser;

    public function login(Request $request)
    {
        // ✅ VALIDASI
        if (!$request->has(['c_comcode','nik','password'])) {
            return $this->errorResponse('Data Tidak Lengkap', 401);
        }

        $c_comcode = $request->c_comcode;
        $userid    = $request->nik;
        $password  = md5($request->password);

        // =========================================
        // 🔥 1. CEK TOKEN DI REDIS (ANTI RELOGIN)
        // =========================================
        $existingToken = Cache::get("user_token:$userid");

        if ($existingToken) {
            $session = Cache::get("token:$existingToken");

            if ($session) {
                return $this->successResponse([
                    'message' => 'Login Sukses (cache)',
                    'token'   => $existingToken,
                    'user'    => $session['user'],
                    'email'   => isset($session['user']->email),
                    'atasan'  => Cache::get("email:$userid")
                ]);
            } else {
                // token mapping ada tapi session hilang → bersihkan
                Cache::forget("user_token:$userid");
            }
        }

        // =========================================
        // 🔥 2. VALIDASI USER KE DB
        // =========================================
        $user = DB::table('sit.admins')
            ->where([
                'nik'      => $userid,
                'password' => $password,
                'blokir'   => 'N'
            ])
            ->first();

        if (!$user) {
            return $this->errorResponse('NIK dan Password Tidak Cocok', 401);
        }

        // cek expired password
        if ($user->exprd < date('Y-m-d')) {
            return $this->errorResponse('Password Expired', 401);
        }

        // =========================================
        // 🔥 3. GENERATE TOKEN BARU
        // =========================================
        $token = Str::random(60);

        $expired = new DateTime();
        $expired->add(new DateInterval('P1D'));

        DB::table('sit.admins')
            ->where('nik', $userid)
            ->update([
                'token'      => $token,
                'expired_at' => $expired
            ]);

        // =========================================
        // 🔥 4. LOAD DATA (CACHE OPTIMIZED)
        // =========================================

        $ctrlbase = Cache::remember("ctrlbase:$c_comcode", 600, function () use ($c_comcode) {
            return DB::table('group.ctrlbase')
                ->where('c_comcode', $c_comcode)
                ->get();
        });

        $krymkta = Cache::remember("area:$userid", 600, function () use ($userid) {
            return DB::table('group.krymkta')
                ->where('C_NIP', $userid)
                ->get();
        });

        $emailatasan = Cache::remember("email:$userid", 300, function () use ($userid) {
            return DB::table('sit.email')->where('nik', $userid)->exists();
        });

        // =========================================
        // 🔧 BUILD DATA USER
        // =========================================
        $ac = [];
        foreach ($krymkta as $v) {
            $ac[] = $v->C_AREACODE;
        }

        $user->code = sprintf("'%s'", implode("', '", $ac));

        foreach ($ctrlbase as $key) {
            $user->{$key->c_varname} = $key->c_value;
        }

        $emailuser = isset($user->email);

        // =========================================
        // 🔥 5. AMBIL AKSES
        // =========================================
        $aksesRows = DB::table('sit.akses')
            ->where('nik', $userid)
            ->orWhere('id_group', $user->id_group ?? null)
            ->get();

        $akses = [];

        foreach ($aksesRows as $row) {
            $modul = $row->modul;

            if (!isset($akses[$modul])) {
                $akses[$modul] = [
                    'buat'=>'N','lihat'=>'N','edit'=>'N','hapus'=>'N',
                    'detail'=>'N','full'=>'N','konfirmasi'=>'N','tutup'=>'N',
                    'print'=>'N','notification'=>'N','excel'=>'N'
                ];
            }

            foreach ($akses[$modul] as $k => $v) {
                if ($row->$k === 'Y') {
                    $akses[$modul][$k] = 'Y';
                }
            }
        }

        // =========================================
        // 🔥 6. SUPERUSER
        // =========================================
        $isSuper = ($user->superuser ?? 'N') === 'Y';

        // =========================================
        // 🔥 7. SIMPAN KE REDIS
        // =========================================
        $sessionData = [
            'nik'       => $userid,
            'user'      => $user,
            'akses'     => $akses,
            'superuser' => $isSuper
        ];

        Cache::put("token:$token", $sessionData, 86400); // 1 hari
        Cache::put("user_token:$userid", $token, 86400);

        // =========================================
        // ✅ RESPONSE
        // =========================================
        return $this->successResponse([
            'message' => 'Login Sukses',
            'token'   => $token,
            'user'    => $user,
            'email'   => $emailuser,
            'atasan'  => $emailatasan
        ]);
    }

    public function logout(Request $request)
    {
        $token = $request->bearerToken();

        $session = Cache::get("token:$token");

        if ($session) {
            Cache::forget("token:$token");
            Cache::forget("user_token:".$session['nik']);
        }

        return $this->successResponse(['message'=>'Logout berhasil']);
    }
}