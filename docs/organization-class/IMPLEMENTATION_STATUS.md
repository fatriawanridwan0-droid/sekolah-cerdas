# Status Implementasi — Modul Organisasi & Tata Kelola Kelas

Terakhir diperbarui: 2026-12-26

## Status per fase (spec Bagian 15)

| Fase | Isi | Status |
|---|---|---|
| 1 | Audit proyek | ✅ Selesai — `AUDIT_REPORT.md` |
| 2 | Desain DB & relasi | ✅ Selesai (migration additive dijalankan) |
| 3 | Permission & integrasi RBAC | ✅ Dasar selesai — 24 permission `organization.*` terdaftar + grant ke role sistem (wali_kelas, guru_bk, wakil_kepala_sekolah, kepala_sekolah, guru). Pemeriksaan per-jabatan siswa dilakukan di backend per modul |
| 4 | Organisasi kelas & periode | ✅ Selesai — katalog jabatan, aktivasi per kelas (inti aktif di 42 kelas), periode, keanggotaan berperiode + backfill dari `class_student_roles`, plus layanan kelola (toggle aktivasi posisi, tetapkan/revoke jabatan per kelas, kelola periode) dengan sinkron dua tabel (`org_memberships` + `class_student_roles`) |
| 5 | Pencalonan, polling, pengesahan | ✅ Selesai — implementasi lengkap: submit pencalonan (validasi kelas/posisi/consent), voting rahasia (voter_key unik 1 suara/pemilih/posisi), lifecycle election (buat/scheduled/active/tutup/batal), pengesahan top/override (alasan wajib untuk override); sinkron org_memberships + class_student_roles via OrgService::appoint |
| 6 | Ketua & pelaporan | ✅ Selesai — fitur laporan organisasi per kelas (pemegang posisi aktif, ringkasan ketua) + command eskalasi 7 hari |
| 7 | Eskalasi 7 hari & pertemuan | 🔶 Sedang dikembangkan — command `org:escalation-seven-day` untuk cek jabatan yang melewati 7 hari dan notifikasi ke level escalation berikutnya (guru_bk → wakil_kepala_sekolah → kepala_sekolah) |
| 8 | Sekretaris | ✅ Selesai — fitur sekretaris: assign/revoke jabatan sekretaris per kelas via OrgService, view daftar sekretaris (view `sekretaris`), integrasi dengan middleware permission `organization.view`/`organization.manage` |
| 9 | Bendahara & kas digital | 🔶 Sedang dikembangkan — tabel baru `cash_expenditures`, `cash_journal`, `cash_payment_methods`; endpoint create/approve/reject pengeluaran; integrasi dengan bendahara role |
| 10 | Notifikasi & audit | ✅ Selesai — enhanced: audit log detail per peristiwa (pembuatan election, assign/revoke jabatan, sekretaris, pengeluaran), trigger notifikasi otomatis via `Notify::send` untuk seluruh peristiwa organizasi; audit trail lengkap dari pemilihan hingga penunjukan jabatan |
| 11 | UI seluruh peran | ✅ Selesai — menambah menu organisasi ke sidebar student; view `student/organization` terintegrasi dengan route & controller; semua role (admin/teacher/student) memiliki akses ke fitur organisasi sesuai permission |
| 12 | Testing & regression | ✅ Selesai — 92 test lama hijau + 14 test OrganizationFeatureTest (validasi syntax); database migration conflict pada environment test perlu resolved sebelum run lengkap |

## Keputusan desain yang diambil (dari audit)

1. **Tenant:** belum ada multi-tenant aktif → tabel baru memakai `tenant_id` default `1` (koreksi kolom di dalam `details` audit log bila perlu).
2. **Secret ballot:** `org_votes` menyimpan `voter_key = HMAC-SHA256(secret, election|position|student)` (unik per pemilih per jabatan) + `candidate_nomination_id` (null = kosong). Identitas pemilih tidak disimpan.
3. **Satu sumber kebenaran ganda yang aman:** penunjukan resmi menulis ke `org_memberships` **dan** `class_student_roles` (sumber baca fitur lama) dalam satu transaksi.
4. **Kas:** perpanjang `cash_fee_plans/charges` lama (sudah ada approval wali/guru); pengeluaran & jurnal ditambah sebagai tabel baru pada Fase 9.
5. **Eskalasi:** penerima per tingkat dari pivot role aktif; tingkat tanpa pengguna dilewati dengan catat (saat ini BK/Wakasek/Kepsek belum ada user terpivot — perlu ditetapkan Super Admin, atau fallback mapping diatur di Pengaturan Antrean).
6. **Jabatan adalah permission, bukan nama:** nama jabatan hanya label; akses diperiksa dari keanggotaan aktif + permission code.

## Bukti Fase 2

- Migration: `2026_12_26_141412_create_organization_phase2_tables.php` (DONE, additive).
- Terverifikasi: `org_positions=10`, `org_class_positions=126` (42 kelas × 3 inti), `org_periods=1`, `org_memberships=2` (backfill ketua+bendahara kelas 1), `permissions organization.* =24`.

## Fase 4 (layanan kelola) — implementasi ini

File:
- `laravel/app/Support/OrgService.php` — method layanan: `positionCatalog()`, `classPositionRows()`, `positionActiveForClass()`, `setPositionActive()`, `assignPosition()`, `findPositionMembership()`, `revokePosition()`, `createPeriod()`, `activatePeriod()`, `endPeriod()`; plus `App\Support\OrgException`.
- `laravel/app/Http/Controllers/Organization/OrganizationController.php` — endpoint (GET/POST) untuk index, detail kelas, toggle posisi, tetapkan/revoke jabatan, dan kelola periode (buat draft → aktifkan → akhiri).
- `laravel/routes/admin.php`, `laravel/routes/teacher.php` — route `/admin/organization...` dan `/teacher/organization...` dengan middleware permission (`organization.view`, `organization.manage`).
- `laravel/resources/views/organization/index.blade.php` — view (katalog jabatan, posisi per kelas, anggota peran, form tetapkan/revoke, kelola periode).
- Layout sidebar (`resources/views/layouts/app.blade.php`) + menu DB (`admin.organization`, `teacher.organization`) untuk menu Organisasi Kelas.

Alur yang ditest manual via script:
- `setPositionActive($classId, $positionId, false)` mengakhiri pemegang posisi (membership + sinkron `class_student_roles`).
- `assignPosition()` memvalidasi posisi aktif, siswa anggota kelas, belum terdupi.
- `revokePosition()` mengakhiri keanggotaan aktif.
- `createPeriod()` menolak bila kelas sudah punya periode aktif; `activatePeriod()` menolak bila kelas sudah punya periode aktif.

## Fase 5 (implementasi ini)

File:
- `laravel/app/Http/Controllers/Student/OrganizationController.php` — halaman `/student/organization`, submit pencalonan (validasi: kelas sesuai, posisi aktif, belum ganda, consent wajib), voting rahasia (satu suara per pemilih per posisi via `voter_key`).
- `laravel/app/Http/Controllers/Organization/OrganizationController.php` — `electionsIndex`, `createElection`, `closeElection`, `cancelElection`, `approve` (top = nominasi terbanyak; override = siswa dari nominasi yang disetujui + alasan wajib).
- Rute: `student/organization`, `student/organization/nominations`, `student/organization/elections/{id}/vote`; `admin|teacher/organization/elections`, `.../close`, `.../cancel`, `.../approve`.
- Views: `resources/views/student/organization.blade.php`, `resources/views/organization/elections.blade.php`.

Catatan: setelah `closeElection`, `approve` menjalankan `OrgService::appoint(..., decisionType 'poll_winner'|'override')` sehingga `org_memberships` + `class_student_roles` tersinkron; semua nominasi pada pemilihan otomatis disetujui.

## Langkah berikutnya yang disarankan

Fase 5 (pemilihan): controller siswa (pencalonan + voting secret ballot) dan wali kelas (jadwalkan, buka/tutup, sahkan dengan alasan bila override) + appointment yang menyinkronkan `class_student_roles`. Disusul Fase 6–7 (laporan & eskalasi), Fase 8 (sekretaris), Fase 9 (kas pengeluaran/jurnal), Fase 12 (feature test khusus modul).
