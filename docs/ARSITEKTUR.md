# Arsitektur Target - Sekolah Cerdas SIMS (Revisi V1 Refactor)

- Status: rancangan resmi, direvisi 20 Desember 2026
- Keputusan arah: **satu proyek utama (V1), satu database aktif**, dikembangkan lewat refactoring bertahap
- Prinsip: **REFACTOR, PRESERVE, IMPROVE**
- Baseline teknologi yang sudah ditetapkan: Laravel, MySQL, Eloquent, JavaScript (frontend), PHPUnit/Pest
- Frontend (Blade vs Vue 3 + Inertia): **menunggu keputusan setelah evaluasi** (`docs/EVALUASI_FRONTEND.md`)

Catatan: `docs/AUDIT_FASE0.md` adalah catatan kondisi awal dan tidak diubah, agar ada pembanding sebelum/sesudah.

## 1. Prinsip

1. Satu proyek utama, satu database aktif (`sekolah_cerdas`). Tidak ada proyek V2.
2. Aplikasi yang berjalan tidak boleh kehilangan fungsi, halaman, akun, atau data.
3. Perubahan dilakukan bertahap dan dapat ditelusuri (Git + dokumentasi + test).
4. Struktur target dicapai dengan memindahkan/menambah, bukan menulis ulang massal.
5. Otorisasi ditegakkan di backend (Policy, Gate, middleware, query), bukan hanya menu.
6. Data akademik, kepegawaian, dan transaksi penting tidak dihapus; gunakan riwayat/soft delete.
7. Setiap menu/tombol harus berfungsi. Modul yang belum selesai ditandai jujur.
8. Migration yang menyentuh data lama harus: diaudit, punya rollback, divalidasi, dan disetujui bila berpotensi mengubah/menghilangkan data.

## 2. Teknologi

| Lapisan | Saat ini | Target | Catatan |
|---|---|---|---|
| Backend | Laravel 12.77 | Laravel | sudah sesuai |
| PHP | 8.2.12 | 8.2+ | sudah sesuai |
| Database | MySQL 8.0.46 | MySQL | sudah sesuai |
| ORM | Eloquent (1 model) | Eloquent (per domain) | perlu diperluas |
| Auth | Controller sendiri + kolom `role` | Laravel Auth + RBAC | bertahap, kompatibel |
| Authorization | Middleware role | Policies + Gates + RBAC | bertahap |
| Frontend | Blade + CSS | Lihat evaluasi | belum diputuskan |
| Test | 2 test bawaan | PHPUnit di MySQL test DB | perlu disiapkan |
| Version control | Git (baru) | Git | ✅ commit awal `6da4bb0` |

## 3. Struktur Modular Monolith (di proyek yang sama)

Modularitas dicapai dengan **ekstraksi bertahap** dari struktur Laravel saat ini:

```text
laravel/app/
  Modules/
    Core/            users, profiles, schools, account types, settings
    Organization/    unit, posisi, profesi, hierarki
    HumanResources/  pegawai, status, pangkat, penugasan
    Students/        siswa, status, enrollment, mutasi
    Parents/         orang tua, relasi, verifikasi
    Academics/       tahun ajaran, kurikulum, mapel, kelas, jadwal
    Attendance/      absensi
    Assessment/      tugas, nilai, rapor
    Finance/         keuangan
    Facilities/      sarpras
    Library/         perpustakaan
    Counseling/      BK
    Communication/   pengumuman, notifikasi
    Reporting/       laporan & dashboard
  Support/           helper lintas modul (Audit, Csv, LegacyPassword, format)
  Providers/         service provider modul
routes/
  web.php              entry route
  modules/*.php        route per modul (dimuat provider)
```

Aturan ekstraksi:
- Satu modul dipindahkan dalam satu waktu.
- Namespace diperbarui dan `composer dump-autoload` + test dijalankan setelah setiap pemindahan.
- View Blade tetap dipertahankan dulu; lokasinya boleh dipindah per modul setelah route stabil.
- Tidak ada pemindahan massal tanpa alasan.

Lapisan di dalam modul (sesuai kebutuhan, bukan dipaksakan):
`Models/`, `Http/Controllers`, `Http/Requests`, `Policies`, `Services`, `Actions`, `DTOs`, `Queries`, `Events`, `Listeners`, `Rules`, `Resources`.

## 4. Identitas dan Akun

- Satu orang = satu akun login (`users`).
- Profil dan hubungan disimpan terpisah: `user_profiles`, siswa, pegawai, orang tua.
- `account_types` + `user_account_types` untuk jenis akun (pegawai, siswa, orang tua, eksternal).
- Role aplikasi dipisah dari jabatan/penugasan.
- Kompatibilitas: selama transisi, kolom `users.role` tetap dipakai sebagai sumber default; tabel `roles`/`user_roles` ditambahkan dan diisi dari nilai lama. Login lama tidak boleh rusak.

## 5. RBAC dan Kewenangan

Model:
- `roles`, `permissions`, `role_permissions`, `user_roles`.
- Policies per resource + Gates global.
- Role awal: `super_admin`, `admin_sekolah`, `kepala_sekolah`, `wakil_kepala_sekolah`, `guru`, `wali_kelas`, `guru_bk`, `tenaga_kependidikan`, `operator`, `bendahara`, `pustakawan`, `laboran`, `siswa`, `orang_tua`.

Keputusan kewenangan:
- **Super Admin** dan **Admin** memiliki akses seluruh modul.
- Perbedaan terletak pada kewenangan yang dilindungi: konfigurasi global, role/permission, kelola sekolah, monitoring sistem.
- Staff: sesuai profesi, permission, dan penugasan.
- Siswa: hanya data sendiri.
- Orang tua: hanya anak yang relasinya terverifikasi.

Matriks kewenangan awal:

| Kemampuan | Super Admin | Admin |
|---|---|---|
| Akses semua modul sekolah | Ya | Ya |
| Kelola role & permission | Ya | Tidak |
| Kelola sekolah / konfigurasi global | Ya | Tidak |
| Monitoring sistem | Ya | Tidak |
| Data operasional satu sekolah | Semua | Semua |

Selama transisi, admin di aplikasi lama tetap memakai akses penuh yang sudah ada (termasuk "Masuk sebagai") agar tidak ada yang kehilangan akses.

## 6. Database: strategi V1

- Database aktif: `sekolah_cerdas`.
- Perubahan hanya lewat **migration additive/kompatibel** (tabel/kolom/index baru, backfill).
- Larangan tanpa persetujuan: `migrate:fresh`, `db:wipe`, `DROP`, `TRUNCATE`, rename/hapus kolom berisi data.
- Tidak membuat tabel duplikat jika yang dibutuhkan sudah ada; cek dulu.

Pemetaan tabel lama ke domain target:

| Tabel sekarang | Domain target | Rencana |
|---|---|---|
| `users` | Core | Dipertahankan, tambah profil/relasi |
| `classes`, `levels`, `subjects`, `academic_years` | Academics | Dipertahankan, ditambah tahun/semester/kurikulum |
| `teaching_assignments`, `timetable` | Academics | Dipertahankan |
| `assignments`, `assignment_submissions`, `assignment_submission_versions`, `grades` | Assessment | Dipertahankan, ditambah assessment/rapor |
| `attendance_sessions`, `attendance_records` | Attendance | Dipertahankan |
| `announcements` | Communication | Dipertahankan |
| `student_registry` | Students | Dipertahankan, jadi sumber data `students` |
| `audit_logs` | Audit | Dipertahankan, tambah login/activity log |
| `password_reset_tokens`, `sessions`, `cache`, `cache_locks` | Infrastruktur | Dipertahankan |
| `user_sessions` | Legacy | Jangan dihapus tanpa persetujuan |
| `app_settings` | Core | Dipertimbangkan jadi `school_settings` |
| (belum ada) | Organization, HR, Parents, Finance, Library, Facilities, Counseling | Tabel baru bertahap |

## 7. Multi-School Readiness

- Tambah `schools` dan `school_profiles`.
- Tambah `school_id` pada tabel operasional secara bertahap: awalnya nullable, di-backfill dengan sekolah default, lalu dijadikan wajib setelah validasi.
- Global scope berbasis sekolah diterapkan setelah backfill terverifikasi.
- Super admin dapat lintas sekolah; admin dibatasi sekolahnya.
- Tidak ada perubahan besar sekaligus; ini pekerjaan beberapa tahap.

## 8. Frontend

Keputusan final menunggu evaluasi (`docs/EVALUASI_FRONTEND.md`). Prinsip:
- Tidak mengganti frontend sebelum evaluasi disetujui.
- 38 halaman Blade tetap berfungsi selama refactor backend.
- Jika Vue dipakai, dilakukan bertahap (island/halaman per halaman), bukan big bang.

## 9. Keamanan

- Auth Laravel, session database, regenerasi session, rate limit.
- CSRF di semua form.
- Hash password aman (bcrypt/argon2), kompatibel dengan hash lama saat transisi.
- Policy/Gate/validasi/form request di backend.
- Transaksi database untuk operasi multi-tabel.
- Audit log + login history.
- Data konseling/kesehatan/dokumen pribadi: permission khusus + log akses.
- Upload: validasi jenis/ukuran, akses lewat route ber-otorisasi.

## 10. Strategi Pengujian

- PHPUnit Feature test per modul.
- **Database pengujian terpisah** (`sekolah_cerdas_test`) dengan skema yang sama, tanpa data pribadi asli - menunggu persetujuan (A3').
- Setiap fitur diuji: sukses, validasi gagal, akses ditolak.
- Uji kompatibilitas login akun lama sebelum mengganti auth.
- Uji role matrix dan lintas sekolah.
- Skrip paritas HTTP lama tetap bisa dipakai sementara.

## 11. Bukan tujuan tahap ini

- Membuat proyek atau database V2.
- Menghapus fitur/halaman lama.
- Rewrite massal.
- Mengganti frontend tanpa persetujuan.
- Menghapus data atau tabel warisan tanpa persetujuan.
