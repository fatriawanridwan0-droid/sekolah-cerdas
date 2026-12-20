<?php

namespace App\Support;

/**
 * Pemilik lampiran tugas: siswa pengumpul dan guru pemilik tugas.
 * Dipakai sebagai resource otorisasi FilePolicy.
 */
final class FileOwner
{
    public function __construct(
        public readonly ?int $studentId,
        public readonly ?int $teacherId,
    ) {
    }
}
