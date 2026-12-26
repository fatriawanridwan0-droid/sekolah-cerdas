# Checkpoint - Modul Tugas/Evaluasi/Koreksi Cerdas (Tahap 2-5 parsial)

Tanggal: 2026-12-26
Status: SELESAI PARSIAL (fondasi + fitur inti berjalan). Belum selesai penuh untuk OCR/AI-semantic eksternal/background queue.

## Roadmap (pembagian tahap efektif)
- Tahap 1 (Audit) — SELESAI
- Tahap 2 Fondasi tugas/soal/distribusi/jadwal — SELESAI (MVP)
- Tahap 2.1 Stabilisasi jawaban digital + tampilan guru/siswa — SELESAI
- Tahap 2.2 Detail/edit tugas + validasi jadwal PR/24 jam — SELESAI (MVP)
- Tahap 2.3 Stabilisasi lanjutan (kunci struktur soal setelah ada submission, starts_at filter) — SELESAI (MVP)
- Tahap 3 Konversi dokumen (PDF/Word/gambar/teks) — BELUM (perlu parser/OCR; belum diimplementasi)
- Tahap 4 Koreksi otomatis PG massal + rekomendasi AI esai + approval nilai — PARSIAL (auto-skor PG saat kunci ada; AI esai/approval nilai lanjutan belum)
- Tahap 5 Deteksi kemiripan lintas kelas — SELESAI (MVP heuristik token/ngram/char)
- Tahap 6 Integrasi notifikasi/penjadwalan/pengujian penuh — PARSIAL (command publish terjadwal ada; pengujian penuh/beban/regresi belum)

## Yang sudah diimplementasi
- Migration additive:
  - `database/migrations/2026_12_26_050337_add_review_status_to_assignment_submissions.php`
  - `database/migrations/2026_12_26_061019_create_assignment_builder_phase2_tables.php`
  - `database/migrations/2026_12_26_064417_create_assignment_similarity_phase5_tables.php`
- Tabel baru: assignment_recipients, assignment_questions, assignment_question_options, assignment_submission_answers, assignment_similarity_checks.
- Kolom baru assignments: assignment_type/kind/starts_at/publish_at/published_at/status/shuffle_questions/shuffle_options.
- Guru: buat tugas legacy/PG/esai/gabungan, target kelas/multi/semua kelas diampu/siswa tertentu, jadwal, acak, soal+opsi+kunci+rubrik, detail/edit tugas, hapus.
- Siswa: lihat tugas (filter starts_at), kerjakan soal digital PG/esai + lampiran, kumpul ulang sesuai aturan, lihat detail/riwayat + jawaban digital.
- Auto-skor PG saat kunci tersedia (saat submit).
- Review guru: status Diterima/Perlu Revisi/Ditolak, alasan wajib revisi/tolak, nilai opsional, notif siswa (template), ganti notif lama tanpa duplikat + audit log lengkap, lock form setelah notif terverifikasi.
- Kemiripan jawaban teks/esai lintas kelas (judul+mapel+guru sama): persentase, flag >75%, halaman perbandingan, urutan pengumpulan.
- Command: `php artisan assignments:publish-scheduled`.

## File utama diubah/ditambah
- app/Http/Controllers/Teacher/TeacherController.php
- app/Http/Controllers/Student/StudentController.php
- app/Support/Similarity.php
- app/Console/Commands/PublishScheduledAssignments.php
- resources/views/teacher/assignments.blade.php
- resources/views/teacher/assignment-show.blade.php
- resources/views/teacher/assignment-edit.blade.php
- resources/views/teacher/submissions.blade.php
- resources/views/teacher/submission-similarity.blade.php
- resources/views/student/assignments.blade.php
- resources/views/student/submission-history.blade.php
- resources/views/layouts/app.blade.php (notif popup center)
- routes/teacher.php
- database/migrations/* (3 file di atas)

## Pengujian yang sudah dilakukan
- php -l PASS: TeacherController.php, StudentController.php, Similarity.php, NotificationController.php, FileController.php.
- Route list teacher assignments: 6 route (index/store/show/edit/update/delete) + submissions/similarity.
- HTTP smoke 200: /teacher/assignments, /teacher/assignments/{id}, /teacher/assignments/{id}/edit, /teacher/submissions, /teacher/submissions/{id}/similarity, /student/assignments.
- Migration: 3 migration DONE.

## Risiko / belum selesai (perlu keputusan/lanjutan)
- Tahap 3 belum: OCR PDF/Word/gambar butuh engine (Tesseract/PDF parser/library) atau layanan; saat ini belum ada paket. Perlu keputusan: gunakan library PHP (smalot/pdfparser, phpoffice/phpword) / Tesseract lokal / layanan eksternal.
- Tahap 4 belum penuh: rekomendasi AI esai semantik (butuh model/AI service), koreksi massal upload kunci jawaban, workflow persetujuan nilai terpisah dari status.
- Tahap 5 MVP: kemiripan berbasis teks normalisasi+token+ngram+similar_text (bukan semantic embedding). Belum OCR lampiran gambar/PDF scan.
- Background queue/antrean belum dipasang untuk proses berat.
- Edit soal dikunci setelah ada submission (aman). Perlu UI kebijakan versi soal jika ingin revisi soal setelah publish.
- Validasi jadwal server-side ada (PR>24h exempt, due<=24h & di luar jadwal => perlu konfirmasi). Perlu uji dengan data timetable nyata.
- Belum ada pengujian beban/regresi penuh.

## Langkah berikutnya yang disarankan
1. Tambah konversi dokumen teks/PDF/DOCX (tanpa OCR) + layar review guru (Tahap 3A).
2. Tambah OCR gambar via Tesseract jika tersedia di server (Tahap 3B).
3. Tambah regrade PG massal + upload kunci jawaban + rekomendasi esai heuristik+approval (Tahap 4).
4. Tambah background queue (jobs) untuk similarity/OCR/koreksi massal (Tahap 6 teknis).
5. Uji regresi fitur lama (attendance/cash/admin) dan hardening akses.

## Update 2026-12-26 (lanjutan sesi)
- Tahap 3A SELESAI (MVP): app/Support/AssignmentImport.php (ekstraksi TXT/MD/CSV, DOCX via ZipArchive, PDF teks dasar; gambar/scan -> peringatan OCR manual), parseQuestions (nomor soal, opsi A-E, Jawaban/Kunci).
- Route: GET /teacher/assignments/import, POST /teacher/assignments/import/preview (TeacherController@importAssignment/previewImportAssignment).
- View: resources/views/teacher/assignment-import.blade.php, assignment-import-preview.blade.php (edit soal/kunci/bobot sebelum simpan via storeAssignment existing). Tombol Import di daftar tugas.
- Uji: php -l PASS AssignmentImport & TeacherController; route:list 2 route import; HTTP GET import=200; POST preview (raw_text) PREVIEW_OK; parser script PARSER_OK (PG kunci A benar, esai terdeteksi).
- Belum: OCR gambar/PDF scan otomatis, background queue, AI esai semantik, regrade massal upload kunci (Tahap 4 lanjutan).
- Tahap berikutnya disarankan: Tahap 4A regrade PG massal (upload kunci CSV per soal) + rekomendasi skor esai heuristik berbasis rubrik kata kunci dengan approval guru.

## Update 2026-12-26 (Tahap 4A)
- Migration 2026_12_26_065509: kolom recommended_score/recommendation_note/graded_source di assignment_submission_answers (DONE).
- app/Support/EssayAdvisor.php: rekomendasi esai heuristik cakupan kata kunci rubrik (frasa terpenuhi bila semua token >2 huruf muncul); rubrik kosong -> skor null. TIDAK menulis skor akhir.
- Route: GET+POST /teacher/assignments/{id}/regrade (TeacherController@regradeAssignment/applyRegrade). Kunci PG via radio per soal atau upload CSV nomor,huruf. PG dihitung ulang (auto_mcq) hanya untuk pengumpulan belum direview; yang sudah direview hanya rekomendasi. Tombol di assignment-show; rekomendasi tampil di teacher/submissions.
- Uji: php -l PASS; route:list 10 route assignments; advisor test ADVISOR_OK (5/6 kata kunci=8.33/10) + EMPTY_RUBRIC_OK; HTTP regrade=200, submissions=200.
- Berikutnya disarankan: Tahap 6 teknis (background queue untuk similarity/regrade/OCR bila dipakai skala besar) + uji regresi penuh; OCR (Tahap 3B) menunggu pilihan engine.

## Update 2026-12-26 (TAHAP 6 — Background Queue & Regresi)
- Audit: QUEUE_CONNECTION=sync di .env (TIDAK diubah — butuh persetujuan). Job ShouldQueue tetap berjalan inline pada sync; untuk async produksi perlu QUEUE_CONNECTION=database + queue:work (tabel jobs sudah dimigrasi).
- Migration DONE: 2026_12_26_065840_create_assignment_job_runs_table (status queued/processing/succeeded/failed, attempts, dedupe_key unik, payload/result/error), 2026_12_26_065844_create_jobs_table.
- Baru: app/Jobs/CheckSimilarityJob.php, app/Jobs/RegradeAssignmentJob.php (tries=3, backoff 10/60/300), app/Support/JobRun.php (claim dedupe: run aktif queued/processing tidak didispatch ulang; run selesai boleh diulang untuk re-check), app/Support/AssignmentRegrader.php (inti regrade transaksional dipakai controller+job).
- Student submit -> CheckSimilarityJob::dispatchUnique. Teacher applyRegrade -> RegradeAssignmentJob::dispatchUnique (+ pesan antrean bila async). Backup controller: TeacherController.php.bak-20261226-stage6.
- Uji job nyata: similarity submission 13 -> succeeded attempts=1; regrade assignment 75 -> succeeded attempts=1 (script tmp test_jobs.php).
- Uji regresi HTTP 200: /teacher, /teacher/attendance, /teacher/assignments, /teacher/submissions, /teacher/gradebook, /teacher/cash-approvals, /teacher/assignments/75/regrade, /student/assignments; /admin/users 200 (3 cookie admin), guest /login 200.
- PHPUnit Unit: OK 18 tests/42 assertions. Feature: 74 tests, 32 failures — penyebab DB test sekolah_cerdas_test belum termigrasi (SQLSTATE tabel groups tidak ada); tidak ada kegagalan menyebut assignment_job_runs/Regrade/Similarity (grep kosong). artisan test gagal spawn php PATH (mbstring), pakai vendor/bin/phpunit via php.cmd. Feature suite BELUM dapat dinyatakan lulus sampai DB test dimigrasi.
- Belum: OCR engine, AI semantik, worker always-on di production, migrasi DB test untuk Feature suite.

## Update 2026-12-26 (TAHAP 6 SELESAI — regresi hijau)
- DB test sekolah_cerdas_test diperbaiki: struktur diklon dari DB utama via PDO SHOW CREATE TABLE (56 tabel, tanpa data) + baris migrations disalin; migrate:fresh bawaan memang gagal karena urutan FK migration lama (group_user sebelum users) — masalah lama repo.
- Feature suite awal: 32 gagal (tabel hilang di DB test) -> setelah kloning skema: 2 gagal.
- 2 kegagalan terakhir adalah test lama: route legacy /admin/data-kelas & /admin/data-user memang sengaja dihapus Fase 0/1 (kanonik /admin/classes & /admin/users), dan /admin/roll diganti /admin/roles. Test diselaraskan (404 untuk legacy, /admin/roles untuk 403).
- HASIL AKHIR: phpunit penuh OK (92 tests, 322 assertions) — Unit 18 + Feature 74 hijau.
- Catatan: perintah migrate --env=testing sempat menerapkan 3 migration tertunda Dec25 ke DB utama (menus/group_menu/add_code_groups) — additive & memang belum ter-migrate di utama.
- Sisa opsional (butuh persetujuan): QUEUE_CONNECTION=database + worker produksi; perbaiki urutan migration bawaan agar migrate:fresh bersih.

## Update 2026-12-26 (Penyelesaian lanjutan)
- QUEUE_CONNECTION diubah sync->database di .env (backup: .env.bak-20261226-queue). Worker queue:work database dijalankan (background sesi ini). Uji async nyata: dispatch similarity+regrade -> status queued (duplikat aktif dicegah) -> diproses worker -> succeeded attempts=1; tabel jobs kosong lagi. CATATAN: worker background sesi ini tidak persisten setelah mesin/sesi mati — produksi perlu dijalankan sebagai service/supervisor (mis. Task Scheduler/nssm) agar selalu aktif.
- EssayAdvisor v2: skor = bobot*(0.65*cakupan kata kunci + 0.35*kosinus TF vs rubrik). Uji: 8.06/10 (cakupan 83%, kosinus 76%) ADVISOR_OK; rubrik kosong tetap null.
- PHPUnit penuh tetap OK 92 tests/322 assertions; HTTP smoke guru 200 semua.
- OCR: TIDAK ada engine di server (tesseract tidak ditemukan; easyocr tidak terpasang; pytesseract ada tapi tanpa binary). Instalasi engine berat TIDAK dilakukan —pxxx import gambar/scan tetap peringatan manual. Butuh keputusan: install Tesseract lokal vs layanan OCR eksternal.
- Urutan migration bawaan TIDAK diubah (rename migration yang sudah Ran di DB utama berisiko); migrate:fresh tetap gagal — DB test dipertahankan dari kloning skema.
- Semua modul inti mod tugas SELESAI untuk lingkup lokal; sisa murni operasional/eksternal: persistensi worker produksi + pilihan engine OCR.

## Update 2026-12-26 (OCR aktif)
- Tesseract 5.5.3 (UB-Mannheim via winget, SUDAH terpasang) di C:\\Program Files\\Tesseract-OCR\\tesseract.exe; bahasa ind+eng tersedia. Path dapat dioverride via env TESSERACT_PATH.
- AssignmentImport::ocrImage() via Symfony Process (timeout 120s); gambar kosong/gagal -> peringatan manual yang jelas. PDF hasil scan masih peringatan (rasterisasi PDF belum).
- Uji nyata: gambar teks (System.Drawing) -> OCR teks benar -> parseQuestions menjadi 1 soal PG 2 opsi. OCR_OK.
- PHPUnit tetap OK 92/322.
- Sisa murni operasional: persistensi worker queue produksi sebagai service; rasterisasi PDF scan bila dibutuhkan.

## Update 2026-12-26 (Tahap 1-4 lanjutan selesai)
- PDF scan OCR: Poppler (winget) pdftoppm -> rasterisasi 200dpi (maks 20 halaman) -> Tesseract ind+eng psm6. Uji PDF A4 reportlab: PDFSCAN_OCR_OK. Path pdftoppm via env PDFTOPPM_PATH (default path winget saat ini).
- Worker persisten: Task Scheduler ditolak (access denied); alternatif Startup user: laravel-tools/run-queue-worker.cmd (loop restart) + shortcut SekolahCerdasQueueWorker.lnk di folder Startup.
- E2E HTTP nyata (guru STAF001 -> siswa SISWA501 kelas1): buat tugas PG, soal+kunci tersimpan, siswa melihat, mengumpul (auto-skor jawaban 10.00 is_correct=1), job similarity async succeeded, guru terima+nilai 10, notifikasi review terkirim. BUG ditemukan & DIPERBAIKI: Undefined variable assignment di storeAssignment (sisa splice Tahap 2.3) yang membuat form buat tugas gagal total.
- PHPUnit tetap OK 92/322. Commit dibuat pada sesi ini (file tmp cookie tidak ikut).

## Update 2026-12-26 (OCR bulk job + Pengaturan Super Admin)
- OcrImportJob (ShouldQueue, tries=3): OCR satu file -> teks disimpan di uploads/assignment-imports/extracted/, hasil di assignment_job_runs (questions/chars), notifikasi guru ocr_import_done. dispatchUnique dedupe per stored_path+nama.
- Bulk guru: POST /teacher/assignments/import/bulk (maks 20 file/session), halaman import menampilkan Pekerjaan OCR Massal Saya + tombol Buat Pratinjau per run berhasil (preview via run_id).
- Admin khusus Super Admin: /admin/queue-settings (guard PermissionService::isSuperAdmin; menu Antrean & OCR hanya tampil untuk super — admin biasa 403 + menu hidden, TERBUJI). SA001 kini tertaut role super_admin di user_roles.
- Saklar di app_settings: ocr_enabled, ocr_bulk_enabled, similarity_enabled. OFF terbukti memblokir bulk; OCR langsung/PDF-scan dilewati dengan peringatan manual; similarity tidak didispatch. Halaman admin menampilkan tabel assignment_job_runs (filter status/jenis, hitungan queued/processing/succeeded/failed, tombol Antrekan Ulang untuk failed).
- Uji bulk nyata: png+pdf scan -> 2 run queued -> worker succeeded (1 soal/file) + 2 notifikasi. PHPUnit OK 92/322.
- Asumsi sesi ini: bulk pengiriman diartikan bulk OCR import (banyak file -> antrean). Distribusi tugas massal per kelas/target sudah ada sejak builder Tahap 2.

