# Security Scan Initial Report (Lokal)

- Tanggal: 2026-12-25
- Project: `D:\sekolah-cerdas`
- Scope: pemeriksaan awal lokal, project-scoped (tanpa ubah source code)

## 1) Tool & Sumber Instalasi

| Tool | Versi | Sumber resmi | File unduhan | Verifikasi |
|---|---:|---|---|---|
| Gitleaks | 8.30.1 | https://github.com/gitleaks/gitleaks/releases/tag/v8.30.1 | `gitleaks_8.30.1_windows_x64.zip` + `gitleaks_8.30.1_checksums.txt` | SHA256 checksum: **MATCH** |
| Trivy | 0.77.0 | https://github.com/aquasecurity/trivy/releases/tag/v0.77.0 | `trivy_0.77.0_windows-64bit.zip` + `trivy_0.77.0_checksums.txt` | SHA256 checksum: **MATCH** |

Lokasi instalasi (project-scoped, no PATH global):
- `D:\sekolah-cerdas\tools\security\gitleaks\gitleaks.exe`
- `D:\sekolah-cerdas\tools\security\trivy\trivy.exe`
- Download cache: `D:\sekolah-cerdas\tools\security\_downloads\`
- Report lokal: `D:\sekolah-cerdas\tools\security\_reports\`

## 2) Jenis Pemeriksaan

### Gitleaks (secret scan)
- Command (lokal, redacted): `gitleaks dir D:\sekolah-cerdas --report-path ...\gitleaks-report.json --report-format json --redact --no-banner --exit-code 0 --max-target-megabytes 5`
- Scope: direktori kerja project (file <= 5MB). File besar dilewati (log/vendor binary besar/tool binary/zip download).
- Catatan: scan ini mendeteksi pola; hasil bisa berisi false positive. Tidak ada nilai secret yang dicetak.

### Trivy (dependency + misconfig scan)
- Command (lokal): `trivy fs D:\sekolah-cerdas\laravel --scanners vuln,misconfig --format json --output ...\trivy-laravel-report.json --skip-dirs ...vendor --skip-dirs ...laravel-tools --skip-dirs ...tools\security --timeout 10m`
- Scope: folder `laravel` (lockfile terdeteksi: `composer.lock`), vendor diskip, scanner vuln+misconfig.
- Catatan: Trivy mengunduh vulnerability DB/checks bundle (metadata) saat first run; **tidak ada upload source code**. Misconfig scanner mendeteksi 0 file config pada scope ini.

## 3) Hasil Ringkas

### Gitleaks
- Total temuan: **8** (7 `generic-api-key`, 1 `sidekiq-secret`)
- Tidak ada isi secret yang ditampilkan.

| Lokasi (file:line) | Rule | Keterangan aman | Tindak lanjut |
|---|---|---|---|
| `D:/sekolah-cerdas/.env:14` | generic-api-key | File env lokal (sudah di-ignore git). Potensi kredensial nyata; nilai tidak ditampilkan. | Verifikasi manual oleh owner; pastikan tidak pernah di-commit; rotasi jika pernah terekspos. |
| `D:/sekolah-cerdas/backups/uji-artifacts-archive-20261220054413.json:177` | generic-api-key | File backup lokal (folder backups di-ignore). | Review manual; simpan backup sensitif di lokasi aman/terenkripsi. |
| `D:/sekolah-cerdas/backups/uji-artifacts-archive-20261220054413.json:185` | generic-api-key | Sama seperti di atas. | Review manual. |
| `D:/sekolah-cerdas/backups/uji-artifacts-archive-20261220054413.json:193` | generic-api-key | Sama seperti di atas. | Review manual. |
| `D:/sekolah-cerdas/backups/uji-artifacts-archive-20261220054413.json:201` | generic-api-key | Sama seperti di atas. | Review manual. |
| `D:/sekolah-cerdas/laravel/vendor/symfony/mime/MimeTypes.php:2838` | generic-api-key | Kemungkinan **false positive** (file vendor Symfony, bukan secret aplikasi). | Abaikan/allowlist bila terkonfirmasi FP. Jangan edit vendor. |
| `D:/sekolah-cerdas/tools/security/gitleaks/README.md:47` | sidekiq-secret | **False positive** (contoh dokumentasi Gitleaks). | Abaikan/allowlist. |
| `D:/sekolah-cerdas/tools/security/gitleaks/README.md:574` | generic-api-key | **False positive** (contoh dokumentasi Gitleaks). | Abaikan/allowlist. |

### Trivy
- Target discan: `composer.lock` (1 file)
- Vulnerabilities: **0**
- Misconfigurations: **0**
- Secrets: **0** (scanner secret tidak dipakai)

## 4) Rekomendasi

1. Prioritas: review `.env` dan file backup lokal untuk memastikan tidak ada kredensial aktif yang bocor/ter-commit. Jangan cetak nilai secret di chat/log.
2. Tambahkan `.gitleaksignore` atau config allowlist untuk FP yang terkonfirmasi (vendor Symfony mime map, README gitleaks) — hanya setelah review manual.
3. Jalankan Trivy berkala dengan scope tambahan bila perlu (mis. scan config Docker/IaC jika ada) dan pertimbangkan `--include-dev-deps` sesuai kebijakan.
4. Pastikan folder `tools/security/_downloads/` dan `tools/security/_reports/` serta binary tool tidak ter-commit.

## 5) Batasan Pemeriksaan

- Gitleaks: file >5MB dilewati; scan direktori (bukan full git history deep scan khusus); bisa ada false positive/false negative.
- Trivy: hanya folder `laravel`, vendor diskip, scanner vuln+misconfig; 0 config file terdeteksi oleh misconfig scanner pada scope ini; DB vuln diunduh saat run pertama.
- Tidak ada perbaikan otomatis, tidak ada perubahan dependency/config Laravel, tidak ada source code dikirim ke cloud.

## 6) Konfirmasi

- Tidak ada file aplikasi Laravel yang diubah oleh scan.
- Tidak ada nilai secret asli yang ditulis di laporan ini.
