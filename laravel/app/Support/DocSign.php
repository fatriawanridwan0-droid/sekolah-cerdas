<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Helper bersama untuk dokumen berisi TTD (tanda tangan):
 * - file TTD pengguna (storage/app/signatures/user_{id}.*)
 * - data URI TTD untuk cetak/PDF (base64)
 * - NIP pengguna (users.nip bila ada, staff_profiles.nip, lalu identifier)
 * - tanggal Indonesia
 * - lokasi/alamat sekolah (sekolah.lokasi)
 */
class DocSign
{
    /** Simpan tanda tangan data URI ke WebP. */
    public static function storeDataUri(int $userId, string $dataUri): bool
    {
        if (! preg_match('/^data:image\/webp;base64,(.+)$/is', $dataUri, $matches)) {
            return false;
        }

        $binary = base64_decode($matches[1], true);
        if ($binary === false || $binary === '') {
            return false;
        }

        $imageInfo = @getimagesizefromstring($binary);
        if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== 'image/webp') {
            return false;
        }

        $dir = storage_path('app/signatures');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach (glob($dir . '/user_' . $userId . '.*') ?: [] as $oldFile) {
            @unlink($oldFile);
        }

        $path = $dir . '/user_' . $userId . '.webp';
        return @file_put_contents($path, $binary) !== false;
    }

    /** Hapus tanda tangan pengguna. */
    public static function delete(int $userId): void
    {
        foreach (glob(storage_path('app/signatures/user_' . $userId . '.*')) ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    /** Path file TTD pengguna; null bila belum ada. */
    public static function signatureFile(int $userId): ?string
    {
        $matches = glob(storage_path('app/signatures/user_' . $userId . '.*')) ?: [];
        foreach ($matches as $match) {
            if (is_file($match) && filesize($match) > 0) {
                return $match;
            }
        }
        return null;
    }

    /** Data URI (base64) TTD; null bila pengguna belum mengatur TTD. */
    public static function signatureDataUri(?int $userId): ?string
    {
        if (! $userId) {
            return null;
        }
        $path = self::signatureFile($userId);
        if (! $path) {
            return null;
        }
        $mime = mime_content_type($path) ?: 'image/png';
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    /** NIP pengguna: users.nip (jika ada), staff_profiles.nip, lalu identifier. */
    public static function nipOf($user): string
    {
        if (! $user) {
            return '-';
        }
        $nip = null;
        try {
            if (Schema::hasColumn('users', 'nip')) {
                $nip = $user->nip ?? null;
            }
        } catch (\Throwable $e) {
            $nip = null;
        }
        if (! $nip) {
            try {
                $nip = DB::table('staff_profiles')->where('user_id', $user->id)->value('nip');
            } catch (\Throwable $e) {
                $nip = null;
            }
        }
        return trim((string) ($nip ?: ($user->identifier ?? ''))) ?: '-';
    }

    /** Tanggal Indonesia, mis. "28 Desember 2026". */
    public static function indonesianDate($date): string
    {
        $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $d = \Illuminate\Support\Carbon::parse($date);
        return $d->day . ' ' . $months[(int) $d->month] . ' ' . $d->year;
    }

    /** Kota/alamat sekolah aktif (Pengaturan Sekolah -> Lokasi). */
    public static function schoolCity(): string
    {
        $school = DB::table('sekolah')->where('is_active', 1)->orderBy('id')->first()
            ?: DB::table('sekolah')->orderBy('id')->first();
        return trim((string) ($school->lokasi ?? '')) ?: '-';
    }
}
