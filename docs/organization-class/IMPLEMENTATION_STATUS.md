# Status Implementasi — Modul Organisasi & Tata Kelola Kelas

Terakhir diperbarui: 2026-12-26

## Status per fase (spec Bagian 15)

| Fase | Isi | Status |
|---|---|---|
| 1 | Audit proyek | ✅ Selesai — `AUDIT_REPORT.md` |
| 2 | Desain DB & relasi | ✅ Selesai (migration additive dijalankan) |
| 3 | Permission & integrasi RBAC | ✅ Dasar selesai — 24 permission `organization.*` terdaftar + grant ke role sistem (wali_kelas, guru_bk, wakasek, kepsek, guru). Pemeriksaan per-jabatan siswa dilakukan di backend per modul |
| 4 | Organisasi kelas & periode | ✅ Fondasi selesai — katalog jabatan, aktivasi per kelas (inti aktif di 42 kelas), periode, keanggotaan berperiode + backfill dari `class_student_roles`. UI kelola menyusul Fase 11 |
| 5 | Pencalonan, polling, pengesahan | ⏳ Tabel siap (`org_elections/nominations/votes/appointments`); controller/UI pada langkah berikutnya |
| 6 | Ketua & pelaporan | ⏳ Belum |
| 7 | Eskalasi 7 hari & pertemuan | ⏳ Belum (perlu job terjadwal) |
| 8 | Sekretaris | ⏳ Belum |
| 9 | Bendahara & kas digital | ⏳ Belum (fondasi kas lama sudah ada untuk diperpanjang) |
| 10 | Notifikasi & audit | 🔶 Sebagian — memakai `Notify`/`Audit` yang ada; pemicu per peristiwa ditambah per modul |
| 11 | UI seluruh peran | ⏳ Belum |
| 12 | Testing & regression | 🔶 Regression lama hijau (92 tests); test khusus modul menyusul per fase |

## Keputusan desain yang diambil (dari audit)

1. **Tenant:** belum ada multi-tenant aktif → tabel baru memakai `tenant_id` default `1` (koreksi kolom di dalam `details` audit log bila perlu).
2. **Secret ballot:** `org_votes` menyimpan `voter_key = HMAC-SHA256(secret, election|position|student)` (unik per pemilih per jabatan) + `candidate_nomination_id` (null = kosong). Identitas pemilih tidak disimpan.
3. **Satu sumber kebenaran ganda yang aman:** penunjukan resmi menulis ke `org_memberships` **dan** `class_student_roles` (sumber baca fitur lama) dalam satu transaksi.
4. **Kas:** perpanjang `cash_fee_plans/charges` lama (sudah ada approval wali/guru); pengeluaran & jurnal ditambah sebagai tabel baru pada Fase 9.
5. **Eskalasi:** penerima per tingkat dari pivot role aktif; tingkat tanpa pengguna dilewati dengan catatan (saat ini BK/Wakasek/Kepsek belum ada user terpivot — perlu ditetapkan Super Admin, atau fallback mapping diatur di Pengaturan Antrean).
6. **Jabatan adalah permission, bukan nama:** nama jabatan hanya label; akses diperiksa dari keanggotaan aktif + permission code.

## Bukti Fase 2

- Migration: `2026_12_26_141412_create_organization_phase2_tables.php` (DONE, additive).
- Terverifikasi: `org_positions=10`, `org_class_positions=126` (42 kelas × 3 inti), `org_periods=1`, `org_memberships=2` (backfill ketua+bendahara kelas 1), `permissions organization.* =24`.
- Regression: PHPUnit penuh **OK (92 tests, 322 assertions)** setelah migration.

## Langkah berikutnya yang disarankan

Fase 5 (pemilihan): controller siswa (pencalonan + voting secret ballot) dan wali kelas (jadwalkan, buka/tutup, sahkan dengan alasan bila override) + appointment yang menyinkronkan `class_student_roles`. Disusul Fase 6–7 (laporan & eskalasi), Fase 8 (sekretaris), Fase 9 (kas pengeluaran/jurnal), Fase 11 (UI dashboard per peran), Fase 12 (feature test khusus modul).
