<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UniqueCode
{
    /** Buat kode unik (huruf kecil, garis bawah) dari sebuah nama untuk kolom `code` di tabel tertentu. */
    public static function make(string $table, string $name, string $fallback = 'kode'): string
    {
        $base = Str::limit(Str::slug($name, '_'), 50, '');
        if ($base === '') {
            $base = $fallback;
        }
        $code = $base;
        $i = 2;
        while (DB::table($table)->where('code', $code)->exists()) {
            $code = $base.'_'.$i++;
        }

        return $code;
    }
}
