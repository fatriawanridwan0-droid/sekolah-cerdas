# Audit Proyek — Modul Organisasi & Tata Kelola Kelas

Tanggal: 2026-12-26 · Fase 1 (audit) sebelum implementasi.

## A. Teknologi & arsitektur (terverifikasi)

| Aspek | Temuan |
|---|---|
| Framework | Laravel 12.77, PHP 8.2.12, MySQL (`sekolah_cerdas`), single-school deployment |
| Frontend | Blade + CSS murni (`public/assets/styles.css`), tanpa SPA |
| Routing | `routes/{admin,teacher,student,shared,auth}.php`, middleware `auth`, `role:*`, `permission:*` |
| Auth/RBAC | `users.role` legacy + pivot `user_roles↔roles`; definisi kanonik Super Admin = `roles.is_super` via `App\Services\Access\PermissionService`/`AccountAccessService`. Tabel `permissions` (62 baris) + `role_permissions` |
| Multi-tenant | **Belum ada konsep tenant**; tabel `sekolah` ada tapi kosong/tidak dipakai operasional. Rekomendasi: kolom `tenant_id` default `1` hanya pada tabel modul baru (persiapan masa depan, tanpa mengubah modul lama) |
| Notifikasi | Tabel `notifications` (user_id, type, title, body, link, data JSON, read_at) via `App\Support\Notify`; popup recent + badge |
| Antrean | `QUEUE_CONNECTION=database` + worker (Startup script), tracking `assignment_job_runs`, Saklar Super Admin di `/admin/queue-settings` |
| Audit log | `App\Support\Audit::log()` → `audit_logs` (actor, event, entity, details JSON, ip). Tidak ada kolom tenant/kelas → konteks disimpan di `details` |
| File | Disk `uploads`, akses lewat `FileController` (cek kepemilikan), validasi MIME/ekstensi per fitur |
| Pengujian | PHPUnit 92 tests hijau (Unit+Feature, `DatabaseTransactions`, DB test `sekolah_cerdas_test`) |

## B. Fitur yang sudah ada & dapat dipakai ulang (jangan duplikasi)

| Kebutuhan modul | Komponen existing | Data |
|---|---|---|
| Wali kelas per kelas | `classes.homeroom_teacher_id` | 42/42 kelas terisi ✓ |
| Ketua kelas & bendahara | `class_student_roles` (class_id, student, **role_type free-text**, status, assigned_by, approved_by/at) — **tanpa periode/tanggal mulai-akhir** | 2 baris aktif (ketua+bendahara kelas 1) |
| Menu ketua (absensi kelas) | Sidebar kondisional + `StudentController::classAttendance()` (cek peran aktif di kelas sendiri) | Berjalan |
| Kas kelas | `cash_fee_plans` (nominal, due_date, **status + approved_by/at + approval_note**) + `cash_fee_charges` (status, paid_at, confirmed_by). Alur siswa/bendahara (`Student\CashController`) + approval guru (`Teacher\CashApprovalController`) sudah ada | 0 baris (belum ada data produksi) |
| Role sistem BK/Waka/Kepsek | Roles `guru_bk`, `wakil_kepala_sekolah`, `kepala_sekolah`, `wali_kelas` **ada** | Pivot user: wali_kelas=4, guru=16, **BK/Wakasek/Kepsek = 0 user** |
| Tahun ajaran | `academic_years` (starts_on/ends_on/is_active) | 13 baris, 1 aktif (2026/2027) |
| Pengumuman | `announcements` (audience all/students/teachers/class) | 27 baris |
| Permission granular | Pola `permission:code,code2` di route; belum ada permission `organization.*` maupun `cash.*` (kas lama dijaga oleh peran kelas + approval, bukan permission code) | Perlu registrasi baru |

## C. Kekurangan (gap) terhadap spec

1. **Tidak ada** struktur organisasi/periode/jabatan formal, masa berlaku jabatan, pencalonan, polling, pengesahan, pengunduran diri.
2. `class_student_roles` tidak punya tanggal mulai/akhir & periode — jabatan kedaluwarsa belum bisa dievaluasi.
3. Kas lama tidak punya: pengaturan versi (nominal per periode + keputusan wali), pengeluaran, ledger transaksi immutable, reversal, rekap saldo dari jurnal.
4. **Tidak ada** laporan/eskalasi/pertemuan/notulen/agenda/piket sama sekali.
5. Penerima eskalasi tingkat 2–4 (BK/Wakasek/Kepsek) **belum ada user** — rancangan eskalasi wajib tahan terhadap tingkat kosong (lewati + catat alasan), dan pemetaan alternatif harus bisa diatur Super Admin.
6. `sekolah`/tenant belum terpakai — `tenant_id` disiapkan sebagai default `1` pada tabel baru saja.

## D. Risiko integrasi

- **Dua sumber kebenaran jabatan:** fitur lama membaca `class_student_roles`. Modul baru **wajib menyinkronkan** penunjukan ke tabel itu (atau membaca keduanya) agar absensi ketua & kas bendahara lama tidak rusak.
- **Data pivot role guru tidak lengkap** (banyak user hanya fallback legacy `users.role`). Resolusi penerima eskalasi harus gabungan: pivot role **atau** fallback mapping yang diatur Super Admin.
- **Secret ballot:** menyimpan `voter_id + candidate_id` telanjang akan membocorkan pilihan bila tabel terbaca. Rancangan: simpan `voter_key = HMAC(secret, election+position+user)` unik + `candidate_id`; identitas pemilih tidak disimpan.
- Mengubah `cash_fee_*` yang sudah punya alur approval: **perpanjang, jangan ganti** (tambah kolom/tabel pengeluaran & jurnal, biarkan charges lama tetap jalan).

## E. Rekomendasi implementasi (keputusan desain untuk dijalankan)

1. **DB additive per fase**, tidak mengubah tabel lama selain kolom tambahan bila perlu. Tabel baru: `org_positions`, `org_class_positions`, `org_periods`, `org_memberships`, `org_elections`, `org_nominations`, `org_votes`, `org_appointments`, lalu laporan/eskalasi/pertemuan, sekretaris, dan kas pengeluaran+jurnal.
2. **Penunjukan resmi menulis ke dua tempat:** `org_memberships` (formal, berperiode) **dan** `class_student_roles` (kompatibilitas fitur lama) dalam satu transaksi.
3. **Permission** `organization.*` didaftarkan di tabel `permissions` (module `organization`) dan diberikan ke role sistem yang relevan (`wali_kelas`, `guru_bk`, `wakil_kepala_sekolah`, `kepala_sekolah`); hak siswa per jabatan diperiksa dari keanggotaan aktif di backend.
4. **Eskalasi** via job terjadwal (`EscalateReportsJob`, idempotent per tingkat), “penanganan memadai” = baris tindakan nyata di `class_report_actions`, bukan sekadar status/buka notifikasi. Tingkat tanpa penerima aktif dilewati dengan catatan.
5. **Kas:** pakai ulang `cash_fee_plans/charges`; tambah `class_cash_expenses` + `class_cash_transactions` (jurnal). Saldo = hasil jurnal; pengeluaran mengurangi saldo hanya saat `realized`.
6. **Notifikasi & audit** memakai sistem yang ada (`Notify`, `Audit::log` dengan konteks kelas di details).
7. Urutan rilis per fase spec (Fase 4→12), tiap fase smoke test HTTP + PHPUnit tetap hijau.

## F. File & tabel yang kemungkinan berubah

- Baru: migration `org_*`, `class_report_*`, `class_cash_expenses/transactions`; controller `Organization/*`, `Student/OrganizationController`, view `organization/*` & `student/organization/*`; job `EscalateReportsJob`.
- Diubah (additive): `routes/{student,teacher,admin}.php`, sidebar layout (menu kondisional per permission), `Student\CashController` (tautan ke pengeluaran/jurnal — hanya penambahan), seeder permission.
- Tidak disentuh: modul tugas/absensi lama selain pembacaan `class_student_roles` yang dipertahankan.

## G. Pengujian yang dibutuhkan

- Feature test per spec Bagian 14 (pemilihan, secret ballot satu suara, pengesahan+alasan, kedaluwarsa jabatan, laporan & eskalasi 7 hari/idempoten/darurat langsung, sekretaris, kas: saldo hanya berubah saat realisasi, reversal, privasi tunggakan, bendahara tidak menyetujui sendiri).
- Smoke HTTP per peran (siswa biasa, ketua, sekretaris, bendahara, wali kelas, BK, Wakasek, Kepsek, admin biasa).
- Regression penuh (PHPUnit 92 yang ada harus tetap hijau).

## Status

Fase 1 selesai. Lanjut Fase 2 (skema DB additive) pada sesi yang sama; fase berikutnya bertahap per modul.
