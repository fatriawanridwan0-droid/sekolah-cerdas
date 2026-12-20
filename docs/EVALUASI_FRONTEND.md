# Evaluasi Frontend (A2) - Blade vs Vue 3 + Inertia

- Tanggal: 20 Desember 2026
- Status: **evaluasi selesai, menunggu keputusan pemilik proyek**
- Tidak ada paket yang dipasang atau file frontend yang diubah.

## Kondisi saat ini

- 38 halaman Blade (server-side rendering) memakai satu sistem CSS (`public/assets/styles.css`).
- Form, tabel, filter, pagination, dan validasi berjalan lewat request HTTP biasa.
- Interaksi JavaScript kecil dipakai seperlunya (toggle target pengumuman, pilihan kelas-mapel, konfirmasi hapus).
- Tidak ada `node_modules` Laravel dan belum ada build Vite untuk aplikasi.
- Belum ada Vue atau Inertia.

## Kebutuhan interaksi nyata

| Halaman | Interaksi | Cukup dengan Blade? |
|---|---|---|
| Pengguna, daftar induk, kelas, mapel | tabel, filter, form | Ya |
| Kenaikan kelas | multi-select siswa, pratinjau | Ya (HTML multi-select) |
| Buku nilai, absensi | form tabel | Ya |
| Dashboard | statistik | Ya |
| Grafik/laporan interaktif (belum ada) | butuh komponen | Nanti, cocok untuk island |

Belum ada halaman yang benar-benar membutuhkan state kompleks di browser.

## Opsi

### A. Tetap Blade (server-side) + CSS yang ada
- Usaha: 0.
- Risiko: rendah.
- Manfaat: stabilitas, tim PHP mudah merawat, tidak ada build step.
- Kekurangan: navigasi penuh reload, interaksi kompleks terbatas.

### B. Vue 3 + Inertia penuh (big bang)
- Usaha: tinggi - middleware Inertia, 38 halaman ditulis ulang menjadi komponen Vue, auth/CSRF/validasi disesuaikan, build + deploy berubah, test ditulis ulang.
- Risiko: tinggi - aplikasi berjalan bisa rusak, semua halaman harus diporting.
- Manfaat: SPA, komponen reusable, state mudah untuk form kompleks.
- Dampak ke 38 halaman: semua harus dimigrasikan.

### C. Hybrid bertahap - Blade tetap, Vue hanya untuk komponen tertentu
- Usaha: sedang, bertahap.
- Risiko: sedang-rendah (hanya halaman yang dimigrasikan yang berubah).
- Manfaat: interaktivitas pada halaman yang benar-benar butuh (mis. pratinjau kenaikan kelas, grafik dashboard), tanpa menulis ulang semuanya.
- Dampak: halaman lain tetap Blade; Vue dipasang lewat Vite untuk komponen island.

## Perbandingan

| Kriteria | A: Blade | B: Vue+Inertia penuh | C: Hybrid |
|---|---|---|---|
| Usaha | nol | sangat tinggi | sedang |
| Risiko merusak aplikasi berjalan | rendah | tinggi | rendah-sedang |
| Waktu ke fitur baru | cepat | lambat | sedang |
| Manfaat jangka panjang | cukup | tinggi | tinggi bertahap |
| Dampak 38 halaman | none | semua | sebagian kecil |
| Kesesuaian baseline "frontend Vue" | tidak | ya | ya (bertahap) |

## Rekomendasi

**Opsi C (hybrid bertahap)**, dengan catatan:
- Sekarang kerjakan fondasi dan modul dengan Blade (Opsi A) agar tidak berhenti.
- Aktifkan Vite + Vue hanya ketika ada halaman yang butuh interaksi kompleks, lalu migrasikan halaman itu satu per satu.
- Opsi B (Vue + Inertia penuh) hanya disarankan jika seluruh tim pindah ke pendekatan SPA.

Alasan: aplikasi sedang berjalan, 38 halaman sudah berfungsi, dan kebutuhan interaksi saat ini belum menuntut SPA. Ini menjaga prinsip **PRESERVE** sambil membuka jalan ke Vue.

## Keputusan yang dibutuhkan

Pilih salah satu:
1. A: tetap Blade.
2. C: hybrid bertahap (rekomendasi).
3. B: Vue 3 + Inertia penuh.

Setelah dipilih, baru `npm install` / pemasangan paket dijalankan.
