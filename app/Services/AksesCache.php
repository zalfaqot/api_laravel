<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AksesCache
{
    public static function get($nik, $groupId): array
    {
        // Cache::forget("akses:$nik:$groupId");

        $key = "akses:$nik:$groupId";

        return Cache::remember($key, 300, function () use ($nik, $groupId) {

            $rows = DB::table('sit.akses')
                ->where(function ($q) use ($nik, $groupId) {
                    $q->where('nik', $nik)
                      ->orWhere('id_group', $groupId);
                })
                ->get();

            $result = [];

            foreach ($rows as $row) {
                $modul = $row->modul;

                if (!isset($result[$modul])) {
                    $result[$modul] = [
                        'buat' => 'N',
                        'lihat' => 'N',
                        'edit' => 'N',
                        'hapus' => 'N',
                        'detail' => 'N',
                        'full' => 'N',
                        'konfirmasi' => 'N',
                        'tutup' => 'N',
                        'print' => 'N',
                        'notification' => 'N',
                        'excel' => 'N',
                    ];
                }

                // merge: kalau ada Y → jadi Y
                foreach ($result[$modul] as $keyAksi => $val) {
                    if ($row->$keyAksi === 'Y') {
                        $result[$modul][$keyAksi] = 'Y';
                    }
                }
            }

            return $result;
        });
    }

    public static function check($nik, $groupId, $modul, $aksi): bool
    {
        $akses = self::get($nik, $groupId);

        if (!isset($akses[$modul])) {
            return false;
        }

        // FULL override
        if ($akses[$modul]['full'] === 'Y') {
            return true;
        }

        return isset($akses[$modul][$aksi]) && $akses[$modul][$aksi] === 'Y';
    }

    public static function clear($nik, $groupId)
    {
        Cache::forget("akses:$nik:$groupId");
    }
}