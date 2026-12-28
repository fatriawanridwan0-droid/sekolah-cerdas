<?php

namespace Database\Seeders;

use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryLoan;
use App\Models\User;
use App\Support\LibraryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Seeder demo modul Perpustakaan (idempoten, aman dijalankan berulang).
 *
 * Isi:
 *  - Akun Staf Perpustakaan (PUSTAKAWAN001) dan Kepala Perpustakaan (KEPALAPERPUS001)
 *    beserta profil lengkap, role RBAC, tipe akun, dan profesi.
 *  - Buku fisik pelajaran (SD kelas V & SMA kelas XI) beserta salinan.
 *  - Buku digital dengan berkas PDF nyata di storage/app/private/library/uploads.
 *  - Contoh peminjaman beberapa siswa (satu terlambat + denda belum lunas),
 *    satu peminjaman guru, satu peminjaman digital, dan satu riwayat pengembalian.
 *
 * Prasyarat (jalankan berurutan):
 *   php artisan db:seed --class=LibraryPermissionSeeder --force
 *   php artisan db:seed --class=UserProfileCompletionSeeder --force
 *   php artisan db:seed --class=LibraryDemoSeeder --force
 */
class LibraryDemoSeeder extends Seeder
{
    private const ROLE_ID_STAFF = 'pustakawan';

    private const ROLE_ID_HEAD = 'kepala_perpustakaan';

    public function run(): void
    {
        $library = app(LibraryService::class);

        // 1. Akun petugas perpustakaan.
        $pustakawan = $this->ensureAccount(
            identifier: 'PUSTAKAWAN001',
            fullName: 'Yuni Lestari, S.IP.',
            email: 'pustakawan001@demo.sekolah.local',
            roleCode: self::ROLE_ID_STAFF,
            professionCode: 'pustakawan',
            accountTypeCode: 'pegawai',
            person: [
                'nik' => '3203015406920001',
                'gender' => 'P',
                'birth_place' => 'Bandung',
                'birth_date' => '1992-06-14',
                'religion' => 'Islam',
                'citizenship' => 'WNI',
                'ethnicity' => 'Sunda',
                'address' => 'Jl. Perpustakaan No. 12',
                'rt' => '02',
                'rw' => '05',
                'kelurahan' => 'Sukamaju',
                'kecamatan' => 'Cicendo',
                'kabupaten_kota' => 'Bandung',
                'provinsi' => 'Jawa Barat',
                'postal_code' => '40111',
                'phone' => '081234570101',
                'notes' => 'Staf Perpustakaan demo.',
            ],
            staff: [
                'nip' => '199206142024012101',
                'nuptk' => '1000000013000101',
                'staff_category' => 'pppk',
                'contract_type' => 'pppk_penuh',
                'tmt' => '2024-01-02',
                'contract_start' => '2024-01-02',
                'contract_end' => null,
                'sk_number' => 'SK/DEMO/PUSTAKAWAN/2026',
                'main_subject' => 'Perpustakaan',
                'notes' => 'Staf Perpustakaan demo.',
            ],
        );

        $kepalaPerpus = $this->ensureAccount(
            identifier: 'KEPALAPERPUS001',
            fullName: 'Drs. Hendra Wijaya, M.Pd.',
            email: 'kepala.perpustakaan001@demo.sekolah.local',
            roleCode: self::ROLE_ID_HEAD,
            professionCode: 'pustakawan',
            accountTypeCode: 'pegawai',
            person: [
                'nik' => '3203012203800002',
                'gender' => 'L',
                'birth_place' => 'Semarang',
                'birth_date' => '1980-03-22',
                'religion' => 'Islam',
                'citizenship' => 'WNI',
                'ethnicity' => 'Jawa',
                'address' => 'Jl. Pendidikan No. 8',
                'rt' => '04',
                'rw' => '02',
                'kelurahan' => 'Sekeloa',
                'kecamatan' => 'Coblong',
                'kabupaten_kota' => 'Bandung',
                'provinsi' => 'Jawa Barat',
                'postal_code' => '40132',
                'phone' => '081234570102',
                'notes' => 'Kepala Perpustakaan demo.',
            ],
            staff: [
                'nip' => '198003222006041102',
                'nuptk' => '1000000013000202',
                'staff_category' => 'pns',
                'contract_type' => null,
                'tmt' => '2006-04-01',
                'contract_start' => null,
                'contract_end' => null,
                'sk_number' => 'SK/DEMO/KEPALA-PERPUS/2026',
                'main_subject' => 'Perpustakaan',
                'notes' => 'Kepala Perpustakaan demo.',
            ],
        );

        // 2. Buku fisik pelajaran + salinan.
        $matematikaSd = $this->ensurePhysicalBook([
            'title' => 'Matematika untuk SD/MI Kelas V',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022440011',
            'category' => 'Buku Teks Pelajaran',
            'description' => 'Buku teks pelajaran Matematika untuk siswa kelas V sekolah dasar.',
            'loan_policy' => 'returnable',
            'fine_per_day' => 1000,
            'target_classes' => [1],
        ], 4, $pustakawan->id);

        $ipasSd = $this->ensurePhysicalBook([
            'title' => 'IPAS untuk SD/MI Kelas V',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022440028',
            'category' => 'Buku Teks Pelajaran',
            'description' => 'Buku teks pelajaran Ilmu Pengetahuan Alam dan Sosial untuk siswa kelas V sekolah dasar.',
            'loan_policy' => 'returnable',
            'fine_per_day' => 1000,
            'target_classes' => [1],
        ], 3, $pustakawan->id);

        $bIndoSma = $this->ensurePhysicalBook([
            'title' => 'Bahasa Indonesia untuk SMA/SMK Kelas XI',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022440035',
            'category' => 'Buku Teks Pelajaran',
            'description' => 'Buku teks pelajaran Bahasa Indonesia untuk siswa kelas XI SMA/SMK.',
            'loan_policy' => 'returnable',
            'fine_per_day' => 1000,
            'target_classes' => [3],
        ], 3, $pustakawan->id);

        $bIngSma = $this->ensurePhysicalBook([
            'title' => 'Bahasa Inggris untuk SMA/SMK Kelas XI',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022440042',
            'category' => 'Buku Teks Pelajaran',
            'description' => 'Buku teks pelajaran Bahasa Inggris untuk siswa kelas XI SMA/SMK.',
            'loan_policy' => 'returnable',
            'fine_per_day' => 1000,
            'target_classes' => [3],
        ], 2, $pustakawan->id);

        $pancasilaSma = $this->ensurePhysicalBook([
            'title' => 'Pendidikan Pancasila untuk SMA/SMK Kelas XI',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022440059',
            'category' => 'Buku Teks Pelajaran',
            'description' => 'Buku teks pelajaran Pendidikan Pancasila untuk siswa kelas XI SMA/SMK.',
            'loan_policy' => 'returnable',
            'fine_per_day' => 1000,
            'target_classes' => [3],
        ], 3, $pustakawan->id);

        $informatikaSma = $this->ensurePhysicalBook([
            'title' => 'Informatika untuk SMA/SMK Kelas XI',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022440066',
            'category' => 'Buku Teks Pelajaran',
            'description' => 'Buku teks pelajaran Informatika untuk siswa kelas XI SMA/SMK.',
            'loan_policy' => 'returnable',
            'fine_per_day' => 1000,
            'target_classes' => [3],
        ], 2, $pustakawan->id);

        // 3. Buku digital + berkas PDF nyata.
        $digitalMatematika = $this->ensureDigitalBook([
            'title' => 'Buku Digital: Matematika untuk SD/MI Kelas V',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022441015',
            'category' => 'Buku Digital Pelajaran',
            'description' => 'Versi digital buku Matematika kelas V SD/MI untuk akses baca dan unduh.',
            'digital_license_count' => 5,
            'target_classes' => [1],
            'download_policy' => 'allow',
            'file_name' => 'Buku-Digital-Matematika-SD-Kelas-V.pdf',
            'path' => 'library/uploads/demo-buku-digital-matematika-sd-kelas-v.pdf',
        ], $pustakawan->id);

        $digitalIpas = $this->ensureDigitalBook([
            'title' => 'Buku Digital: IPAS untuk SD/MI Kelas V',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022441022',
            'category' => 'Buku Digital Pelajaran',
            'description' => 'Versi digital buku IPAS kelas V SD/MI untuk akses baca dan unduh.',
            'digital_license_count' => 5,
            'target_classes' => [1],
            'download_policy' => 'allow',
            'file_name' => 'Buku-Digital-IPAS-SD-Kelas-V.pdf',
            'path' => 'library/uploads/demo-buku-digital-ipas-sd-kelas-v.pdf',
        ], $pustakawan->id);

        $digitalBIndo = $this->ensureDigitalBook([
            'title' => 'Buku Digital: Bahasa Indonesia untuk SMA/SMK Kelas XI',
            'author' => 'Tim Penyusun Kemendikbudristek',
            'publisher' => 'Pusat Perbukuan, Kemendikbudristek',
            'isbn' => '9786022441039',
            'category' => 'Buku Digital Pelajaran',
            'description' => 'Versi digital buku Bahasa Indonesia kelas XI SMA/SMK untuk akses baca dan unduh.',
            'digital_license_count' => 5,
            'target_classes' => [3],
            'download_policy' => 'allow',
            'file_name' => 'Buku-Digital-Bahasa-Indonesia-SMA-Kelas-XI.pdf',
            'path' => 'library/uploads/demo-buku-digital-bahasa-indonesia-sma-kelas-xi.pdf',
        ], $pustakawan->id);

        // 4. Peminjam demo (akun yang sudah ada dari seed utama).
        $siswaDina = $this->findUser('SISWA501', 'Dina Putri Kirana');
        $siswaRaka = $this->findUser('SISWA502', 'Raka Arya Pratama');
        $siswaBagas = $this->findUser('SISWA101', 'Bagas Siswa Uji');
        $guruDewi = $this->findUser('GURU001', 'Dewi Anggraini, S.Pd.');

        // 5. Peminjaman contoh.
        // 5a. Dina (kelas 5A) meminjam buku Matematika fisik — aktif.
        $this->ensureLoan($library, [
            'student_id' => $siswaDina->id,
            'loan_type' => 'fisik',
            'book' => $matematikaSd,
            'notes' => 'Demo: pinjaman fisik siswa (Matematika Kelas V)',
            'actor' => $pustakawan,
        ]);

        // 5b. Raka (kelas 5A) meminjam buku IPAS fisik — dibuat terlambat + denda belum lunas.
        $overdueLoan = $this->ensureLoan($library, [
            'student_id' => $siswaRaka->id,
            'loan_type' => 'fisik',
            'book' => $ipasSd,
            'notes' => 'Demo: pinjaman fisik terlambat (IPAS Kelas V)',
            'actor' => $pustakawan,
        ]);
        if ($overdueLoan && ! $overdueLoan->fine()->exists()) {
            $today = now()->startOfDay();
            $overdueLoan->loan_date = $today->copy()->subDays(14)->toDateString();
            $overdueLoan->due_date = $today->copy()->subDays(7)->toDateString();
            $overdueLoan->return_date = null;
            $overdueLoan->status = 'active';
            $overdueLoan->save();
        }
        // Sinkronisasi keterlambatan & pembuatan denda (idempoten).
        $library->syncOverdueLoans();

        // 5c. Bagas (kelas 11A) meminjam buku digital Bahasa Indonesia — aktif.
        $this->ensureLoan($library, [
            'student_id' => $siswaBagas->id,
            'loan_type' => 'digital',
            'book' => $digitalBIndo,
            'notes' => 'Demo: pinjaman digital (Bahasa Indonesia Kelas XI)',
            'actor' => $pustakawan,
        ]);

        // 5d. Raka juga meminjam buku digital IPAS — aktif (total 2 pinjaman aktif).
        $this->ensureLoan($library, [
            'student_id' => $siswaRaka->id,
            'loan_type' => 'digital',
            'book' => $digitalIpas,
            'notes' => 'Demo: pinjaman digital (IPAS Kelas V)',
            'actor' => $pustakawan,
        ]);

        // 5e. Guru (Ibu Dewi) meminjam buku fisik Bahasa Inggris — aktif (semua non-orang tua boleh meminjam).
        $this->ensureLoan($library, [
            'student_id' => $guruDewi->id,
            'loan_type' => 'fisik',
            'book' => $bIngSma,
            'notes' => 'Demo: pinjaman guru (Bahasa Inggris Kelas XI)',
            'actor' => $pustakawan,
        ]);

        // 5f. Riwayat: Bagas meminjam Bahasa Indonesia fisik lalu mengembalikannya tepat waktu.
        $returnedLoan = $this->ensureLoan($library, [
            'student_id' => $siswaBagas->id,
            'loan_type' => 'fisik',
            'book' => $bIndoSma,
            'notes' => 'Demo: riwayat pengembalian (Bahasa Indonesia Kelas XI)',
            'actor' => $pustakawan,
        ]);
        if ($returnedLoan && $returnedLoan->status !== 'returned') {
            $library->processReturn($returnedLoan, [
                'return_date' => now()->toDateString(),
                'condition_notes' => 'Dikembalikan tepat waktu (demo)',
            ], $pustakawan);
        }

        if ($this->command) {
            $this->command->info('Demo perpustakaan siap: akun petugas, buku fisik & digital, peminjaman, dan denda contoh.');
        }
    }

    /**
     * Buat/ pastikan akun petugas perpustakaan beserta profil dan pemetaan RBAC.
     */
    private function ensureAccount(
        string $identifier,
        string $fullName,
        string $email,
        string $roleCode,
        string $professionCode,
        string $accountTypeCode,
        array $person,
        array $staff
    ): User {
        $now = now();
        $adminId = DB::table('users')->where('identifier', 'ADMIN001')->value('id')
            ?? DB::table('users')->where('role', 'admin')->value('id');

        $user = User::where('identifier', $identifier)->first();
        if (! $user) {
            $user = User::create([
                'identifier' => $identifier,
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => Hash::make((string) env('SEED_TEACHER_PASSWORD', 'GuruDemo!2026')),
                'role' => 'teacher',
                'class_id' => null,
                'is_active' => 1,
                'must_change_password' => 0,
            ]);
        }

        $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
        $professionId = DB::table('professions')->where('code', $professionCode)->value('id');
        $accountTypeId = DB::table('account_types')->where('code', $accountTypeCode)->value('id');
        if (! $roleId || ! $professionId || ! $accountTypeId) {
            throw new RuntimeException("Master role/profesi/tipe akun belum tersedia untuk akun {$identifier}.");
        }

        DB::table('user_roles')->insertOrIgnore([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'assigned_by' => $adminId,
            'assigned_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $hasAccountType = DB::table('user_account_types')->where('user_id', $user->id)->exists();
        if (! $hasAccountType) {
            DB::table('user_account_types')->insert([
                'user_id' => $user->id,
                'account_type_id' => $accountTypeId,
                'is_primary' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $hasProfession = DB::table('user_professions')->where('user_id', $user->id)->exists();
        if (! $hasProfession) {
            DB::table('user_professions')->insert([
                'user_id' => $user->id,
                'profession_id' => $professionId,
                'started_at' => $staff['tmt'] ?? $now->toDateString(),
                'is_active' => 1,
                'notes' => 'Petugas perpustakaan demo',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $hasPerson = DB::table('person_profiles')->where('user_id', $user->id)->exists();
        if (! $hasPerson) {
            DB::table('person_profiles')->insert(array_merge($person, [
                'user_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        $hasStaff = DB::table('staff_profiles')->where('user_id', $user->id)->exists();
        if (! $hasStaff) {
            DB::table('staff_profiles')->insert(array_merge($staff, [
                'user_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        return $user;
    }

    /**
     * Pastikan buku fisik ada beserta sejumlah salinan.
     */
    private function ensurePhysicalBook(array $attributes, int $copyCount, int $actorId): LibraryBook
    {
        $now = now();
        $book = LibraryBook::where('title', $attributes['title'])
            ->where('book_type', 'fisik')
            ->first();

        if (! $book) {
            $book = LibraryBook::create(array_merge($attributes, [
                'book_type' => 'fisik',
                'status' => 'active',
                'physical_copy_count' => $copyCount,
                'digital_license_count' => 0,
                'fine_enabled' => true,
                'target_classes' => json_encode($attributes['target_classes'] ?? ['all'], JSON_UNESCAPED_UNICODE),
                'download_policy' => 'deny',
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]));
        }

        $existing = $book->copies()->count();
        for ($i = $existing + 1; $i <= $copyCount; $i++) {
            $this->ensureCopy($book, $i);
        }

        $book->physical_copy_count = $book->copies()->count();
        $book->save();

        return $book->fresh();
    }

    private function ensureCopy(LibraryBook $book, int $seq): LibraryCopy
    {
        $number = 'BK-'.$book->id.'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        while (LibraryCopy::where('copy_number', $number)->exists()) {
            $seq++;
            $number = 'BK-'.$book->id.'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        }

        return LibraryCopy::create([
            'book_id' => $book->id,
            'copy_number' => $number,
            'condition' => 'new',
            'status' => 'available',
        ]);
    }

    /**
     * Pastikan buku digital ada beserta berkas PDF nyata di disk local.
     */
    private function ensureDigitalBook(array $attributes, int $actorId): LibraryBook
    {
        $disk = Storage::disk('local');
        $path = $attributes['path'];
        $fileName = $attributes['file_name'];

        if (! $disk->exists($path)) {
            $disk->put($path, $this->buildDemoPdf($attributes['title']));
        }
        $size = $disk->size($path);

        $book = LibraryBook::where('title', $attributes['title'])
            ->where('book_type', 'digital')
            ->first();

        $data = [
            'author' => $attributes['author'] ?? null,
            'publisher' => $attributes['publisher'] ?? null,
            'isbn' => $attributes['isbn'] ?? null,
            'category' => $attributes['category'] ?? null,
            'description' => $attributes['description'] ?? null,
            'book_type' => 'digital',
            'status' => 'active',
            'loan_policy' => 'returnable',
            'physical_copy_count' => 0,
            'digital_license_count' => max(1, (int) ($attributes['digital_license_count'] ?? 1)),
            'fine_per_day' => 0,
            'fine_enabled' => false,
            'target_classes' => json_encode($attributes['target_classes'] ?? ['all'], JSON_UNESCAPED_UNICODE),
            'download_policy' => $attributes['download_policy'] ?? 'allow',
            'digital_file_path' => $path,
            'digital_file_name' => $fileName,
            'digital_file_size' => $size,
            'updated_by' => $actorId,
        ];

        if (! $book) {
            $book = LibraryBook::create(array_merge($data, [
                'title' => $attributes['title'],
                'created_by' => $actorId,
            ]));
        } else {
            $book->fill($data)->save();
        }

        return $book->fresh();
    }

    /**
     * Buat peminjaman bila belum ada (berdasarkan penanda catatan demo).
     */
    private function ensureLoan(LibraryService $library, array $config): ?LibraryLoan
    {
        $student = User::find($config['student_id']);
        $book = $config['book'];
        $actor = $config['actor'];

        // Catatan pengembalian dapat bertambah akhiran " | Kembali: ...", jadi cocokkan awalan penanda demo.
        $existing = LibraryLoan::where('student_user_id', $student->id)
            ->where('book_id', $book->id)
            ->where('loan_type', $config['loan_type'])
            ->where('notes', 'like', $config['notes'].'%')
            ->first();
        if ($existing) {
            return $existing;
        }

        $payload = [
            'student_id' => $student->id,
            'loan_type' => $config['loan_type'],
            'book_id' => $book->id,
            'notes' => $config['notes'],
        ];

        if ($config['loan_type'] === 'fisik') {
            $copy = LibraryCopy::where('book_id', $book->id)
                ->where('status', 'available')
                ->orderBy('id')
                ->first();
            if (! $copy) {
                throw new RuntimeException("Tidak ada salinan tersedia untuk buku '{$book->title}'.");
            }
            $payload['copy_id'] = $copy->id;
        }

        return $library->createLoan($payload, $actor);
    }

    private function findUser(string $identifier, string $fallbackName): User
    {
        $user = User::where('identifier', $identifier)->first()
            ?? User::where('full_name', $fallbackName)->first();
        if (! $user) {
            throw new RuntimeException("Akun demo {$identifier} ({$fallbackName}) tidak ditemukan. Jalankan seed akun utama terlebih dahulu.");
        }

        return $user;
    }

    /**
     * Bangun berkas PDF minimal yang valid (1 halaman) untuk buku digital demo.
     */
    private function buildDemoPdf(string $title): string
    {
        $text = $this->pdfEscape('Buku Digital Demo - '.$title);
        $stream = "BT\n/F1 16 Tf\n72 720 Td\n({$text}) Tj\n0 -28 Td\n/F1 11 Tf\n(Dokumen contoh untuk pengujian modul Perpustakaan Sekolah Cerdas.) Tj\nET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $num = $i + 1;
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function pdfEscape(string $text): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', '', $text) ?? $text;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
