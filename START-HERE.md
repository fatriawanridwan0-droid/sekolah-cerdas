# Mulai di Windows

1. Ekstrak ZIP ke folder kerja, misalnya `D:\Sekolah\sekolah-cerdas`.
2. Buka folder itu di OpenCode atau PowerShell.
3. Pastikan Node.js tersedia (`node -v`). Node 26.13.1 yang Anda gunakan sudah sesuai.
4. Siapkan MySQL Server dan buat konfigurasi lokal:

```powershell
Copy-Item .env.example .env
notepad .env
```

5. Isi DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD, dan SESSION_SECRET. Untuk demo lokal, DB_USER root boleh dipakai sementara. Jangan gunakan root untuk deployment.
6. Instal dependency:

```powershell
npm install
```

7. Inisialisasi skema dan data demo:

```powershell
npm run db:init
npm run db:seed
```

8. Jalankan aplikasi:

```powershell
npm run dev
```

9. Buka `http://localhost:3000`.
10. Uji akun admin, guru, dan siswa pada bagian "Akun demo" di README.md.

Jangan memasukkan data sekolah/siswa asli sebelum konfigurasi keamanan, email, backup, kebijakan, dan UAT selesai.
