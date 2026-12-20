# Standar Pengujian - Sekolah Cerdas

- Tanggal: 20 Desember 2026
- Status: standar resmi (menggantikan kebiasaan uji berbasis command sebagai bukti utama)
- Dokumen terkait: `docs/PETA_APLIKASI.md`, `docs/RENCANA_IMPLEMENTASI.md`, `docs-TEST-PLAN.md` (daftar skenario UAT)

## 1. Prinsip

1. **Database utama adalah pusat pengembangan** (`sekolah_cerdas`). Data hasil pengembangan, percobaan fitur, data dummy, dan hasil uji UI yang berguna boleh tetap tersimpan di sana.
2. **Pengujian mengutamakan UI**: diuji seperti pengguna sebenarnya memakai aplikasi (browser, login, menu, tombol, formulir).
3. **Tidak ada "uji tembak command" sebagai bukti utama.** SQL langsung, curl, request HTTP buatan, atau command line hanya alat bantu teknis dan harus dijelaskan alasannya.
4. **Data uji tidak dihapus otomatis.** Data dummy yang berguna dipertahankan dan diberi penanda jelas.
5. **Satu fitur dianggap teruji** hanya jika seluruh alur (UI → tombol → validasi → backend → database → reload → error handling) sudah diperiksa.

## 2. Lingkungan

| Lingkungan | Nama | Fungsi |
|---|---|---|
| Utama / pengembangan | `sekolah_cerdas` | Semua uji alur pengguna (UI), data nyata pengembangan, data dummy berpenanda |
| Otomatis | `sekolah_cerdas_test` | Hanya PHPUnit / uji otomatis; skema tanpa data pribadi. **Bukan** pengganti DB utama dan bukan tempat uji alur pengguna |

- `sekolah_cerdas_test` tidak dipakai untuk menguji UI.
- Database utama tidak "dibersihkan" kecuali atas persetujuan eksplisit.

## 3. Standar pengujian UI

Setiap skenario minimal memeriksa 7 hal:

1. **Tampilan UI** - halaman terbuka, judul, menu, dan elemen tampil.
2. **Interaksi tombol** - tombol/link benar-benar ditekan dan bereaksi.
3. **Validasi formulir** - input kosong/salah ditolak dengan pesan jelas.
4. **Proses backend Laravel** - aksi tersimpan lewat route/controller/service.
5. **Penyimpanan database** - hasil dicek di database sebagai konfirmasi.
6. **Hasil setelah reload** - halaman dimuat ulang, data tetap tampil benar.
7. **Penanganan error** - kondisi gagal (akses ditolak, file hilang, data tidak valid) ditangani tanpa 500.

### Format skenario

```
ID: UI-<modul>-<nomor>
Tujuan:
Prasyarat:
Langkah UI: (navigasi, isi form, klik)
Hasil yang diharapkan (UI):
Pemeriksaan database:
Kasus error:
Bukti: screenshot / console log / network status
Hasil: PASS / FAIL
```

### Data uji

- Beri penanda jelas: akun `UJI-*`, judul `[UJI-*]`, catatan "Data uji UI".
- Jangan mencampur data dummy tanpa penanda dengan data yang dianggap asli.
- Jangan menghapus data uji atau data yang asal-usulnya tidak pasti.
- Hasil uji yang ingin dipertahankan dicatat di laporan progres.

## 4. Cara mengoperasikan browser

OpenCode memakai browser dalam aplikasi desktop:

1. Buka halaman: `browser.tabs.open({ url })`.
2. Baca halaman: `snapshot` / `find` (mendapat ref elemen).
3. Berinteraksi dengan ref: `click`, `fill`, `select`, `check`, `press`, `scroll`.
4. Tunggu kondisi (bukan tidur): `wait({ text | selector | url })`.
5. Pantau: `console` (error), `network.list/get` (status HTTP, body), `screenshot`.
6. Setelah aksi, snapshot ulang untuk memastikan hasil.

### Kredensial

- OpenCode **tidak mengetik password asli** ke dalam tool call (argumen terlihat di transkrip).
- Login dilakukan sekali oleh pengguna di browser, atau memakai sesi yang sudah login.
- Untuk menguji tampilan guru/siswa, gunakan fitur UI **"Masuk sebagai"** dari akun admin, lalu **"Kembali ke admin"** - tanpa password tambahan.

### Pemantauan proses

- **Console** diperiksa tingkat error setiap halaman.
- **Network** dipakai untuk memastikan status HTTP (200/302/403/419/500) dan tidak ada request gagal yang tak terduga.
- **Screenshot** disimpan sebagai bukti visual.
- **Database** dicek setelah aksi untuk memastikan data benar-benar tersimpan.
- Hasil dicatat jujur; kegagalan didiagnosis, bukan disembunyikan.

## 5. Uji command sebagai pendukung

Skrip `laravel-tools\check-*.js` dan PHPUnit tetap boleh dipakai untuk regresi teknis/otomatis. Aturannya:
- Jelaskan alasan sebelum menjalankannya.
- Hasilnya adalah bukti pendukung, bukan pengganti uji UI.
- Jangan menyimpulkan fitur berfungsi hanya dari status HTTP.

## 6. Kriteria selesai

Sebuah fitur dinyatakan lulus bila:
- Skenario UI utama PASS dengan bukti.
- Validasi dan error handling diuji.
- Data terverifikasi di database dan tetap benar setelah reload.
- Tidak ada error console kritis.
- Data uji berpenanda dan dicatat.

## 7. Catatan pelaksanaan

- Uji UI pertama untuk FASE 3 akan mencakup modul yang sudah ada (login, admin, guru, siswa) sebelum fitur RBAC baru diuji.
- Semua hasil uji dilaporkan di `docs/IMPLEMENTATION_PROGRESS.md`.
