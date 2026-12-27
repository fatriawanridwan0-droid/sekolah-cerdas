<?php

namespace Tests\Feature\Library;

use App\Jobs\LibraryUploadJob;
use App\Models\LibraryBook;
use App\Models\LibraryBudgetProposal;
use App\Models\LibraryBudgetTransaction;
use App\Models\LibraryCopy;
use App\Models\LibraryFine;
use App\Models\LibraryLoan;
use App\Models\LibraryUploadJob as LibraryUploadRecord;
use App\Models\User;
use Database\Seeders\LibraryPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryModuleTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $petugas;
    private User $kepalaPerpus;
    private User $kepalaSekolah;
    private User $tenagaKependidikan;
    private User $bendahara;
    private User $siswa1;
    private User $siswa2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        DB::table('levels')->insert(['id' => 1, 'code' => 'SD', 'name' => 'SD']);
        DB::table('academic_years')->insert([
            'id' => 1, 'name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => 1,
        ]);
        DB::table('classes')->insert([
            ['id' => 1, 'level_id' => 1, 'academic_year_id' => 1, 'grade_number' => 5, 'section' => 'A', 'name' => '5A'],
            ['id' => 2, 'level_id' => 1, 'academic_year_id' => 1, 'grade_number' => 5, 'section' => 'B', 'name' => '5B'],
        ]);

        $roles = [
            ['code' => 'super_admin', 'name' => 'Super Admin', 'level' => 100, 'data_scope' => 'all', 'is_super' => 1],
            ['code' => 'admin_sekolah', 'name' => 'Admin Sekolah', 'level' => 90, 'data_scope' => 'school', 'is_super' => 0],
            ['code' => 'kepala_sekolah', 'name' => 'Kepala Sekolah', 'level' => 80, 'data_scope' => 'school', 'is_super' => 0],
            ['code' => 'guru', 'name' => 'Guru', 'level' => 50, 'data_scope' => 'assigned', 'is_super' => 0],
            ['code' => 'bendahara', 'name' => 'Bendahara', 'level' => 45, 'data_scope' => 'school', 'is_super' => 0],
            ['code' => 'tenaga_kependidikan', 'name' => 'Tenaga Kependidikan', 'level' => 40, 'data_scope' => 'position', 'is_super' => 0],
            ['code' => 'pustakawan', 'name' => 'Pustakawan', 'level' => 40, 'data_scope' => 'position', 'is_super' => 0],
            ['code' => 'siswa', 'name' => 'Siswa', 'level' => 10, 'data_scope' => 'own', 'is_super' => 0],
        ];
        foreach ($roles as $role) {
            DB::table('roles')->insert($role + [
                'is_system' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->seed(LibraryPermissionSeeder::class);

        $this->superAdmin = $this->makeUser('admin', ['super_admin']);
        $this->petugas = $this->makeUser('teacher', ['pustakawan']);
        $this->kepalaPerpus = $this->makeUser('teacher', ['kepala_perpustakaan']);
        $this->kepalaSekolah = $this->makeUser('teacher', ['kepala_sekolah']);
        $this->tenagaKependidikan = $this->makeUser('teacher', ['tenaga_kependidikan']);
        $this->bendahara = $this->makeUser('teacher', ['bendahara']);
        $this->siswa1 = $this->makeUser('student', ['siswa'], 1);
        $this->siswa2 = $this->makeUser('student', ['siswa'], 2);
    }

    private function makeUser(string $legacyRole, array $roleCodes, ?int $classId = null): User
    {
        $id = DB::table('users')->insertGetId([
            'identifier' => 'UJI-'.uniqid(),
            'full_name' => 'User Uji '.$legacyRole.' '.uniqid(),
            'password_hash' => '$2y$10$abcdefghijklmnopqrstuv',
            'role' => $legacyRole,
            'class_id' => $classId,
            'is_active' => 1,
            'must_change_password' => 0,
        ]);
        $roleIds = DB::table('roles')->whereIn('code', $roleCodes)->pluck('id');
        foreach ($roleIds as $roleId) {
            DB::table('user_roles')->insert([
                'user_id' => $id, 'role_id' => $roleId, 'assigned_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return User::findOrFail($id);
    }

    private function createPhysicalBook(string $title, int $copies = 1, array $extra = []): LibraryBook
    {
        $payload = array_merge([
            'title' => $title,
            'author' => 'Penulis Uji',
            'book_type' => 'fisik',
            'loan_policy' => 'returnable',
            'physical_copy_count' => $copies,
            'fine_enabled' => '1',
            'fine_per_day' => 1000,
            'target_classes' => ['all'],
        ], $extra);

        $this->actingAs($this->petugas)->post('/library/books', $payload)->assertRedirect();
        $this->assertEmpty(session('error'), 'Gagal membuat buku: '.(string) session('error'));

        return LibraryBook::where('title', $title)->firstOrFail();
    }

    public function test_rbac_modul_perpustakaan_ditegakkan_di_server(): void
    {
        $this->actingAs($this->petugas)->get('/library')->assertOk();
        $this->actingAs($this->siswa1)->get('/library')->assertOk();
        $this->actingAs($this->siswa1)->get('/library/books')->assertOk();

        $this->actingAs($this->siswa1)->get('/library/settings')->assertForbidden();
        $this->actingAs($this->petugas)->get('/library/settings')->assertForbidden();
        $this->actingAs($this->superAdmin)->get('/library/settings')->assertOk();
        $this->actingAs($this->kepalaPerpus)->get('/library/settings')->assertOk();

        $this->actingAs($this->siswa1)->get('/library/fines')->assertForbidden();
        $this->actingAs($this->siswa1)->get('/library/budget')->assertForbidden();
        $this->actingAs($this->siswa1)->get('/library/access')->assertForbidden();
        $this->actingAs($this->petugas)->get('/library/access')->assertOk();

        $this->actingAs($this->petugas)->get('/library/budget')->assertForbidden();
        $this->actingAs($this->bendahara)->get('/library/budget')->assertOk();
        $this->actingAs($this->tenagaKependidikan)->get('/library/budget')->assertOk();
        $this->actingAs($this->kepalaSekolah)->get('/library/budget')->assertOk();

        $this->actingAs($this->bendahara)->get('/library/reports')->assertOk();
        $this->actingAs($this->petugas)->get('/library/reports')->assertOk();
        $this->actingAs($this->petugas)->get('/library/reports/export-pdf')->assertForbidden();
        $this->actingAs($this->kepalaSekolah)->get('/library/reports/export-pdf')->assertOk();
        $this->actingAs($this->kepalaSekolah)->get('/library/reports/export-excel')->assertOk();

        $this->actingAs($this->petugas)->get('/library/settings')->assertForbidden();
        $this->actingAs($this->petugas)->put('/library/settings', ['physical_loan_duration_days' => 5])->assertForbidden();
        $this->actingAs($this->kepalaPerpus)->put('/library/settings', [
            'physical_loan_duration_days' => 10,
            'physical_fine_per_day' => 2000,
            'physical_fine_max' => 50000,
            'physical_fine_enabled' => 1,
            'physical_allow_indefinite_loan' => 1,
            'physical_indefinite_requires_approval' => 1,
            'physical_late_status_enabled' => 1,
            'digital_access_duration_days' => 5,
            'digital_allow_download' => 1,
            'digital_auto_approve' => 1,
            'library_access_expire_months' => 6,
        ])->assertRedirect('/library/settings');
        $this->assertDatabaseHas('library_settings', ['key' => 'physical_loan_duration_days', 'value' => '10']);
    }

    public function test_peminjaman_fisik_batas_tiga_buku_target_kelas_denda_dan_pengembalian(): void
    {
        $bookA = $this->createPhysicalBook('Buku A', 3);
        $bookB = $this->createPhysicalBook('Buku B', 1);
        $this->assertSame(3, LibraryCopy::where('book_id', $bookA->id)->count());

        $this->actingAs($this->petugas)->get('/library/books/'.$bookA->id)->assertOk();
        $this->actingAs($this->petugas)->get('/library/books/'.$bookA->id.'/edit')->assertOk();

        // Target kelas khusus 5B: siswa kelas 5A tidak boleh melihat detail / meminjam.
        $restricted = $this->createPhysicalBook('Buku Khusus 5B', 1, ['target_classes' => ['2']]);
        $this->actingAs($this->siswa1)->get('/library/books/'.$restricted->id)->assertForbidden();
        $restrictedCopy = LibraryCopy::where('book_id', $restricted->id)->first();
        $this->actingAs($this->siswa1)->post('/library/loans', [
            'loan_type' => 'fisik', 'copy_id' => $restrictedCopy->id,
        ])->assertSessionHas('error');

        $copiesA = LibraryCopy::where('book_id', $bookA->id)->orderBy('id')->get();
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($this->siswa1)->post('/library/loans', [
                'loan_type' => 'fisik', 'copy_id' => $copiesA[$i]->id,
            ])->assertRedirect();
        }
        $this->assertSame(3, LibraryLoan::where('student_user_id', $this->siswa1->id)->count());

        // Peminjaman ke-4 ditolak (maksimal 3 pinjaman aktif).
        $copyB = LibraryCopy::where('book_id', $bookB->id)->first();
        $this->actingAs($this->siswa1)->post('/library/loans', [
            'loan_type' => 'fisik', 'copy_id' => $copyB->id,
        ])->assertSessionHas('error');
        $this->assertSame(3, LibraryLoan::where('student_user_id', $this->siswa1->id)->count());

        // Denda keterlambatan dihitung dari due_date.
        $loan = LibraryLoan::where('student_user_id', $this->siswa1->id)->orderBy('id')->first();
        DB::table('library_loans')->where('id', $loan->id)->update(['due_date' => now()->subDays(5)->toDateString()]);
        $this->actingAs($this->petugas)->get('/library/fines')->assertOk();

        $loan->refresh();
        $this->assertSame('overdue', $loan->status);
        $fine = LibraryFine::where('loan_id', $loan->id)->first();
        $this->assertNotNull($fine);
        $this->assertEquals(5000, (float) $fine->amount);
        $this->assertSame('unpaid', $fine->status);

        // Siswa tidak boleh membayar denda sendiri.
        $this->actingAs($this->siswa1)->post('/library/fines/'.$fine->id.'/pay', ['payment_method' => 'tunai'])->assertForbidden();

        // Kembalikan buku: status kembali & salinan tersedia, tetapi denda tetap belum lunas.
        $this->actingAs($this->petugas)->post('/library/loans/'.$loan->id.'/return', [
            'return_date' => now()->toDateString(),
            'condition_notes' => 'Kondisi baik',
        ])->assertRedirect();
        $loan->refresh();
        $fine->refresh();
        $this->assertSame('returned', $loan->status);
        $this->assertNotNull($loan->return_date);
        $this->assertSame('available', LibraryCopy::find($copiesA[0]->id)->status);
        $this->assertSame('unpaid', $fine->status);
        $this->assertEquals(5000, (float) $fine->amount);

        // Petugas melunasi denda.
        $this->actingAs($this->petugas)->post('/library/fines/'.$fine->id.'/pay', [
            'payment_method' => 'tunai', 'transaction_id' => 'TRX-UJI-1',
        ])->assertRedirect();
        $fine->refresh();
        $this->assertSame('paid', $fine->status);
        $this->assertSame('tunai', $fine->payment_method);
        $this->assertNotNull($fine->paid_at);

        // Pustakawan tidak boleh menonaktifkan buku; hanya Kepala Perpustakaan yang berwenang.
        $this->actingAs($this->petugas)->delete('/library/books/'.$bookB->id)->assertForbidden();

        // Nonaktifkan buku (soft retire), bukan hapus.
        $this->actingAs($this->kepalaPerpus)->delete('/library/books/'.$bookB->id)->assertRedirect();
        $this->assertSame('retired', $bookB->fresh()->status);
    }

    public function test_upload_digital_latar_belakang_target_kelas_baca_unduh_dan_retry(): void
    {
        // Unggah buku digital (QUEUE_CONNECTION=sync pada pengujian).
        $file = UploadedFile::fake()->create('buku-digital.pdf', 120, 'application/pdf');
        $this->actingAs($this->petugas)->post('/library/books', [
            'title' => 'Buku Digital Uji',
            'book_type' => 'digital',
            'digital_license_count' => 1,
            'download_policy' => 'allow',
            'target_classes' => ['2'],
            'digital_file' => $file,
        ])->assertRedirect('/library/books');

        $record = LibraryUploadRecord::firstOrFail();
        $this->assertSame('completed', $record->status);
        $this->assertNotNull($record->book_id);
        $book = LibraryBook::findOrFail($record->book_id);
        $this->assertSame('digital', $book->book_type);
        $this->assertTrue(Storage::disk('local')->exists($book->digital_file_path));

        // Target kelas 5B: siswa 5A tidak boleh, siswa 5B boleh.
        $this->actingAs($this->siswa1)->get('/library/books/'.$book->id)->assertForbidden();
        $this->actingAs($this->siswa2)->get('/library/books/'.$book->id)->assertOk();

        // Pinjam digital & baca.
        $this->actingAs($this->siswa2)->post('/library/loans', [
            'loan_type' => 'digital', 'book_id' => $book->id,
        ])->assertRedirect();
        $loan = LibraryLoan::where('student_user_id', $this->siswa2->id)->firstOrFail();
        $this->assertSame('digital', $loan->loan_type);
        $this->assertNotNull($loan->expires_at);

        $this->actingAs($this->siswa2)->get('/library/loans/'.$loan->id.'/read')->assertOk();
        $this->actingAs($this->siswa2)->get('/library/loans/'.$loan->id.'/download')->assertOk();

        // Siswa lain tidak boleh membaca pinjaman milik siswa 5B.
        $this->actingAs($this->siswa1)->get('/library/loans/'.$loan->id.'/read')->assertForbidden();

        // Setelah kedaluwarsa, akses ditolak di backend.
        DB::table('library_loans')->where('id', $loan->id)->update(['expires_at' => now()->subDay()]);
        $this->actingAs($this->siswa2)->get('/library/loans/'.$loan->id.'/read')->assertForbidden();
        $this->actingAs($this->siswa2)->get('/library/loans/'.$loan->id.'/download')->assertForbidden();

        // Kebijakan unduh ditolak.
        $denyBook = LibraryBook::create([
            'title' => 'Digital Tanpa Unduh', 'book_type' => 'digital', 'status' => 'active',
            'loan_policy' => 'returnable', 'digital_license_count' => 2, 'fine_enabled' => false,
            'target_classes' => 'all', 'download_policy' => 'deny',
            'digital_file_path' => $book->digital_file_path, 'digital_file_name' => 'buku.pdf',
            'digital_file_size' => 100,
        ]);
        $this->actingAs($this->siswa2)->post('/library/loans', ['loan_type' => 'digital', 'book_id' => $denyBook->id])->assertRedirect();
        $denyLoan = LibraryLoan::where('book_id', $denyBook->id)->firstOrFail();
        $this->actingAs($this->siswa2)->get('/library/loans/'.$denyLoan->id.'/read')->assertOk();
        $this->actingAs($this->siswa2)->get('/library/loans/'.$denyLoan->id.'/download')->assertForbidden();

        // Simulasi kegagalan berkas sementara hilang lalu dilanjutkan lewat Retry.
        $failed = LibraryUploadRecord::create([
            'user_id' => $this->petugas->id,
            'original_name' => 'ulang.pdf',
            'temp_path' => 'library/tmp/hilang.pdf',
            'book_type' => 'digital',
            'metadata' => ['title' => 'Buku Ulang', 'target_classes' => ['all']],
            'status' => 'pending',
        ]);
        LibraryUploadJob::dispatchSync($failed->id);
        $failed->refresh();
        $this->assertSame('failed', $failed->status);
        $this->assertNotNull($failed->error);

        Storage::disk('local')->put('library/tmp/hilang.pdf', '%PDF-1.4 dummy');
        $this->actingAs($this->petugas)->post('/library/books/uploads/'.$failed->id.'/retry')->assertRedirect();
        $failed->refresh();
        $this->assertSame('completed', $failed->status);
        $this->assertNotNull($failed->book_id);
        $this->assertDatabaseHas('library_books', ['title' => 'Buku Ulang', 'book_type' => 'digital']);
    }

    public function test_alur_anggaran_dan_laporan_pdf_excel(): void
    {
        $this->actingAs($this->kepalaPerpus)->post('/library/budget', [
            'title' => 'Usulan Buku Paket',
            'description' => 'Penambahan buku paket',
            'amount' => 2500000,
            'proposal_type' => 'buku_baru',
        ])->assertRedirect();

        $proposal = LibraryBudgetProposal::firstOrFail();
        $this->assertSame('pending', $proposal->status);

        // Pihak yang tidak berwenang ditolak.
        $this->actingAs($this->petugas)->post('/library/budget/'.$proposal->id.'/verify')->assertForbidden();
        $this->actingAs($this->bendahara)->post('/library/budget/'.$proposal->id.'/approve')->assertForbidden();
        $this->actingAs($this->tenagaKependidikan)->post('/library/budget/'.$proposal->id.'/approve')->assertForbidden();

        $this->actingAs($this->tenagaKependidikan)->post('/library/budget/'.$proposal->id.'/verify', ['notes' => 'OK'])->assertRedirect();
        $proposal->refresh();
        $this->assertSame('verified', $proposal->status);
        $this->assertNotNull($proposal->verified_by);

        $this->actingAs($this->kepalaSekolah)->post('/library/budget/'.$proposal->id.'/approve', ['notes' => 'Setuju'])->assertRedirect();
        $proposal->refresh();
        $this->assertSame('approved', $proposal->status);
        $tx = LibraryBudgetTransaction::where('proposal_id', $proposal->id)->firstOrFail();
        $this->assertSame('approved', $tx->status);

        $this->actingAs($this->tenagaKependidikan)->post('/library/budget/transactions/'.$tx->id.'/realize')->assertForbidden();
        $this->actingAs($this->bendahara)->post('/library/budget/transactions/'.$tx->id.'/realize')->assertRedirect();
        $this->assertSame('completed', $tx->fresh()->status);

        $this->actingAs($this->bendahara)->get('/library/budget/export')->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->kepalaSekolah)->get('/library/reports')->assertOk();
        $pdf = $this->actingAs($this->kepalaSekolah)->get('/library/reports/export-pdf');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
        $xlsx = $this->actingAs($this->kepalaSekolah)->get('/library/reports/export-excel');
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('content-type'));
    }

    public function test_semua_halaman_utama_modul_dapat_dirender(): void
    {
        $book = $this->createPhysicalBook('Buku Render', 1);
        $this->actingAs($this->petugas)->get('/library/books/create')->assertOk();
        $this->actingAs($this->petugas)->get('/library/loans')->assertOk();
        $this->actingAs($this->petugas)->get('/library/loans/create')->assertOk();
        $this->actingAs($this->petugas)->get('/library/budget/create')->assertForbidden();
        $this->actingAs($this->kepalaPerpus)->get('/library/budget/create')->assertOk();
        $this->actingAs($this->petugas)->get('/library/settings')->assertForbidden();
        $this->actingAs($this->kepalaPerpus)->get('/library/settings')->assertOk();
        $this->actingAs($this->kepalaPerpus)->get('/library/access')->assertOk();
        $this->actingAs($this->kepalaSekolah)->get('/library/reports')->assertOk();

        $copy = LibraryCopy::where('book_id', $book->id)->firstOrFail();
        $this->actingAs($this->siswa2)->post('/library/loans', ['loan_type' => 'fisik', 'copy_id' => $copy->id])->assertRedirect();
        $loan = LibraryLoan::where('student_user_id', $this->siswa2->id)->firstOrFail();
        $this->actingAs($this->petugas)->get('/library/loans/'.$loan->id)->assertOk();
        $this->actingAs($this->siswa2)->get('/library/loans/'.$loan->id)->assertOk();
        $this->actingAs($this->siswa2)->get('/library/loans')->assertOk();
        $this->actingAs($this->siswa2)->get('/library')->assertOk();
        $this->actingAs($this->siswa2)->get('/library/books/'.$book->id)->assertOk();

        DB::table('library_loans')->where('id', $loan->id)->update(['due_date' => now()->subDays(2)->toDateString()]);
        $this->actingAs($this->petugas)->get('/library/fines')->assertOk();
        $fine = LibraryFine::where('loan_id', $loan->id)->firstOrFail();
        $this->actingAs($this->petugas)->get('/library/fines/'.$fine->id)->assertOk();

        $this->actingAs($this->kepalaPerpus)->post('/library/budget', [
            'title' => 'Usulan Render', 'amount' => 1000, 'proposal_type' => 'sarana',
        ])->assertRedirect();
        $proposal = LibraryBudgetProposal::firstOrFail();
        $this->actingAs($this->kepalaPerpus)->get('/library/budget/'.$proposal->id)->assertOk();
        $this->actingAs($this->kepalaPerpus)->get('/library/budget')->assertOk();
    }

    public function test_akses_anggota_tidak_dapat_dicabut_saat_masih_ada_pinjaman(): void
    {
        $book = $this->createPhysicalBook('Buku Akses', 1);
        $copy = LibraryCopy::where('book_id', $book->id)->firstOrFail();

        $this->actingAs($this->siswa2)->post('/library/loans', ['loan_type' => 'fisik', 'copy_id' => $copy->id])->assertRedirect();

        // Pustakawan hanya boleh melihat; pengelolaan akses milik Kepala Perpustakaan.
        $this->actingAs($this->petugas)->post('/library/access/'.$this->siswa2->id, [
            'action' => 'deactivate', 'reason' => 'Uji',
        ])->assertForbidden();

        $this->actingAs($this->kepalaPerpus)->post('/library/access/'.$this->siswa2->id, [
            'action' => 'deactivate', 'reason' => 'Uji',
        ])->assertSessionHas('error');
        $this->assertSame(0, DB::table('library_access_history')->where('user_id', $this->siswa2->id)->count());

        $loan = LibraryLoan::where('student_user_id', $this->siswa2->id)->firstOrFail();
        $this->actingAs($this->petugas)->post('/library/loans/'.$loan->id.'/return', [
            'return_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($this->kepalaPerpus)->post('/library/access/'.$this->siswa2->id, [
            'action' => 'deactivate', 'reason' => 'Lulus',
        ])->assertRedirect('/library/access');
        $this->assertDatabaseHas('library_access_history', ['user_id' => $this->siswa2->id, 'action' => 'deactivate']);

        // Siswa nonaktif tidak dapat meminjam lagi.
        $this->actingAs($this->siswa2)->post('/library/loans', ['loan_type' => 'fisik', 'copy_id' => $copy->id])->assertSessionHas('error');

        $this->actingAs($this->petugas)->get('/library/access')->assertOk();
    }
}
