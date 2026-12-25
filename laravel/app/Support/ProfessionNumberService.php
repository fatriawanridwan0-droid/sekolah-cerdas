<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Nomor identitas turunan profesi (TKT-20261224-001).
 * Format: prefix + (tahun bila id_reset_yearly) + zero-pad id_next.
 * Increment id_next dilakukan dalam transaksi agar tidak bentrok.
 */
class ProfessionNumberService
{
    public function formatExample(object $profession, ?int $next = null): string
    {
        $n = $next ?? (int) $profession->id_next;
        $year = $profession->id_reset_yearly ? (int) ($profession->id_year ?: date('Y')) : '';
        return (string) ($profession->id_prefix ?? '').$year.str_pad((string) max(1, $n), (int) ($profession->id_digits ?: 3), '0', STR_PAD_LEFT);
    }

    public function nextIdentifier(int $professionId): string
    {
        return DB::transaction(function () use ($professionId) {
            $p = DB::table('professions')->where('id', $professionId)->lockForUpdate()->first();
            if (! $p) {
                throw new RuntimeException('Profesi tidak ditemukan.');
            }

            $currentYear = (int) date('Y');
            $idNext = (int) $p->id_next;
            $idYear = $p->id_year ? (int) $p->id_year : null;

            if ($p->id_reset_yearly && $idYear !== $currentYear) {
                $idNext = 1;
                $idYear = $currentYear;
            }

            $yearPart = $p->id_reset_yearly ? $currentYear : '';
            $prefix = (string) ($p->id_prefix ?? '');
            $digits = max(1, (int) ($p->id_digits ?: 3));

            // Cari nomor berikutnya yang benar-benar belum dipakai
            for ($attempt = 0; $attempt < 1000; $attempt++) {
                $candidate = $prefix.$yearPart.str_pad((string) ($idNext + $attempt), $digits, '0', STR_PAD_LEFT);
                if (! DB::table('users')->where('identifier', $candidate)->exists()) {
                    DB::table('professions')->where('id', $professionId)->update([
                        'id_next' => $idNext + $attempt + 1,
                        'id_year' => $p->id_reset_yearly ? $currentYear : $idYear,
                        'updated_at' => now(),
                    ]);
                    return $candidate;
                }
            }
            throw new RuntimeException('Tidak ada nomor identitas tersedia untuk profesi ini.');
        });
    }
}
