<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Operasi tulis terbatas untuk modul SI Sekolah 2.0 (si_sekolah).
 * Semua operasi memakai koneksi si_sekolah dan mencatat actor dari DB utama.
 */
class SiSekolahWrite
{
    public function db()
    {
        return DB::connection('si_sekolah');
    }

    public function actorId(): ?int
    {
        $u = auth()->user();
        if (! $u) {
            return null;
        }
        $id = $this->db()->table('users')->where('username', $u->identifier)->value('id');
        if ($id) {
            return (int) $id;
        }
        $email = $u->email;
        if ($this->db()->table('users')->where('email', $email)->exists()) {
            $email = $u->identifier . '@sekolah.local';
        }
        $levelId = (int) $this->db()->table('levels')
            ->where('code', 'SD')
            ->value('id');

        return (int) $this->db()->table('users')->insertGetId([
            'username' => $u->identifier,
            'email' => $email,
            'password' => $u->password_hash,
            'level_id' => $levelId ?: null,
            'nama_lengkap' => $u->full_name,
            'status' => 'Aktif',
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function createKodeUndangan(array $data): int
    {
        return (int) $this->db()->transaction(function () use ($data) {
            $actor = $this->actorId();
            return $this->db()->table('kode_undangan')->insertGetId([
                'kode' => strtoupper(trim($data['kode'])),
                'level_tujuan' => 3,
                'role_khusus_id' => ! empty($data['role_khusus_id']) ? (int) $data['role_khusus_id'] : null,
                'nama_dibuat_untuk' => $data['nama_dibuat_untuk'] ?? null,
                'email_terbatas' => $data['email_terbatas'] ?? null,
                'kadaluwarsa' => $data['kadaluwarsa'] ?? null,
                'maksimal_pakai' => (int) ($data['maksimal_pakai'] ?? 1),
                'sudah_dipakai' => 0,
                'status' => 'Aktif',
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => $actor,
                'created_at' => now(),
                'updated_by' => $actor,
                'updated_at' => now(),
            ]);
        });
    }

    public function setKodeUndanganStatus(int $id, string $status): void
    {
        $this->db()->transaction(function () use ($id, $status) {
            $actor = $this->actorId();
            $this->db()->table('kode_undangan')->where('id', $id)->update([
                'status' => $status,
                'updated_by' => $actor,
                'updated_at' => now(),
            ]);
        });
    }

    public function createTagihan(array $data): int
    {
        return (int) $this->db()->transaction(function () use ($data) {
            $actor = $this->actorId();
            return $this->db()->table('tagihan_siswa')->insertGetId([
                'siswa_id' => (int) $data['siswa_id'],
                'tahun_ajaran_id' => (int) $data['tahun_ajaran_id'],
                'jenis_biaya_id' => (int) $data['jenis_biaya_id'],
                'periode_label' => trim($data['periode_label']),
                'jatuh_tempo' => $data['jatuh_tempo'],
                'jumlah_total' => (float) $data['jumlah_total'],
                'jumlah_terbayar' => 0,
                'status' => 'Belum Lunas',
                'keterangan' => $data['keterangan'] ?? null,
                'diterbitkan_oleh' => $actor,
                'diterbitkan_at' => now(),
                'created_by' => $actor,
                'created_at' => now(),
                'updated_by' => $actor,
                'updated_at' => now(),
            ]);
        });
    }

    public function createPembayaran(array $data): int
    {
        return (int) $this->db()->transaction(function () use ($data) {
            $actor = $this->actorId();
            return $this->db()->table('pembayaran_siswa')->insertGetId([
                'tagihan_id' => (int) $data['tagihan_id'],
                'siswa_id' => (int) $data['siswa_id'],
                'tanggal_bayar' => $data['tanggal_bayar'] ?: date('Y-m-d'),
                'jumlah_bayar' => (float) $data['jumlah_bayar'],
                'metode' => $data['metode'] ?? 'Tunai',
                'referensi_bukti' => $data['referensi_bukti'] ?? null,
                'status' => 'Menunggu Validasi',
                'kasir_id' => $actor,
                'catatan' => $data['catatan'] ?? null,
                'created_by' => $actor,
                'created_at' => now(),
                'updated_by' => $actor,
                'updated_at' => now(),
            ]);
        });
    }

    public function validasiPembayaran(int $id, string $keputusan): void
    {
        $this->db()->transaction(function () use ($id, $keputusan) {
            $actor = $this->actorId();
            if ($keputusan === 'Valid') {
                $this->db()->statement('CALL sp_validasi_pembayaran(?, ?)', [$id, $actor]);
            } else {
                $this->db()->table('pembayaran_siswa')->where('id', $id)->update([
                    'status' => 'Ditolak',
                    'verifier_id' => $actor,
                    'updated_by' => $actor,
                    'updated_at' => now(),
                ]);
                $row = $this->db()->table('pembayaran_siswa')->where('id', $id)->first();
                if ($row) {
                    $this->refreshTagihan((int) $row->tagihan_id, $actor);
                }
            }
        });
    }

    private function refreshTagihan(int $tagihanId, ?int $actor): void
    {
        $tagihan = $this->db()->table('tagihan_siswa')->where('id', $tagihanId)->first();
        if (! $tagihan) {
            return;
        }
        $paid = (float) $this->db()->table('pembayaran_siswa')
            ->where('tagihan_id', $tagihanId)->where('status', 'Valid')->sum('jumlah_bayar');
        $status = 'Belum Lunas';
        if ($paid >= (float) $tagihan->jumlah_total) {
            $status = 'Lunas';
        } elseif ($paid > 0) {
            $status = 'Sebagian';
        } elseif ($tagihan->jatuh_tempo < date('Y-m-d')) {
            $status = 'Terlambat';
        }
        $this->db()->table('tagihan_siswa')->where('id', $tagihanId)->update([
            'jumlah_terbayar' => $paid,
            'status' => $status,
            'updated_by' => $actor,
            'updated_at' => now(),
        ]);
    }
}
