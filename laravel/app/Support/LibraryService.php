<?php

namespace App\Support;

use App\Models\LibraryAccessHistory;
use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryFine;
use App\Models\LibraryLoan;
use App\Models\LibrarySetting;
use App\Models\User;
use App\Services\Access\PermissionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LibraryService
{
    public const MAX_ACTIVE_LOANS_PER_STUDENT = 3;

    public function __construct(private readonly PermissionService $permissions)
    {
    }

    // ------------------------------------------------------------------
    // Settings
    // ------------------------------------------------------------------

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $value = LibrarySetting::where('key', $key)->value('value');

        return $value === null ? $default : $value;
    }

    public function getBoolSetting(string $key, bool $default = false): bool
    {
        $value = $this->getSetting($key, $default ? '1' : '0');

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function getIntSetting(string $key, int $default = 0): int
    {
        $value = $this->getSetting($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function setSetting(string $key, mixed $value, ?string $description = null, ?int $userId = null): LibrarySetting
    {
        $setting = LibrarySetting::firstOrNew(['key' => $key]);
        if (! $setting->exists) {
            $setting->module = 'library';
            $setting->description = $description;
            $setting->created_by = $userId;
        }
        if ($description !== null) {
            $setting->description = $description;
        }
        $setting->value = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
        $setting->updated_by = $userId;
        $setting->save();

        return $setting;
    }

    // ------------------------------------------------------------------
    // Access helpers
    // ------------------------------------------------------------------

    public function isStudent(User $user): bool
    {
        if (in_array('siswa', $this->permissions->roleCodes($user), true)) {
            return true;
        }

        return $user->role === 'student';
    }

    public function isStaff(User $user): bool
    {
        return ! $this->isStudent($user) && ($user->role === 'admin' || $user->role === 'teacher'
            || $this->permissions->roleCodes($user) !== []);
    }

    /**
     * Orang tua/wali tidak termasuk anggota peminjam perpustakaan.
     */
    public function isParent(User $user): bool
    {
        if ($user->role === 'parent') {
            return true;
        }

        $codes = $this->permissions->roleCodes($user);
        if (in_array('orang_tua', $codes, true)) {
            return true;
        }

        try {
            return DB::table('user_professions as up')
                ->join('professions as p', 'p.id', '=', 'up.profession_id')
                ->where('up.user_id', $user->id)
                ->where('up.is_active', 1)
                ->where('p.code', 'orang_tua')
                ->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Semua pengguna aktif (kecuali orang tua/wali) yang akses perpustakaannya
     * tidak dicabut boleh meminjam buku.
     */
    public function canBorrow(User $user): bool
    {
        return (bool) $user->is_active
            && $this->hasLibraryAccess($user)
            && ! $this->isParent($user);
    }

    public function canManageLoans(User $user): bool
    {
        return $this->permissions->allows($user, 'library.loans.manage');
    }

    public function canManageFines(User $user): bool
    {
        return $this->permissions->allows($user, 'library.loans.manage')
            || $this->permissions->allows($user, 'library.fines.pay');
    }

    /**
     * Daftar anggota aktif yang boleh meminjam (untuk dropdown petugas).
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function eligibleBorrowers(): \Illuminate\Support\Collection
    {
        return User::where('is_active', 1)
            ->where('role', '!=', 'parent')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'identifier', 'role', 'class_id', 'is_active'])
            ->filter(fn (User $u) => $this->canBorrow($u))
            ->values();
    }

    public function targetClasses(LibraryBook $book): array
    {
        return $book->targetClassList();
    }

    /**
     * Apakah user boleh mengakses buku ini (target kelas).
     * Staf/guru/admin tidak dibatasi target kelas; siswa dibatasi.
     */
    public function canAccessBookByClass(LibraryBook $book, User $user): bool
    {
        if ($book->status !== 'active') {
            return false;
        }
        if (! $this->isStudent($user)) {
            return true;
        }

        if (! $this->hasLibraryAccess($user)) {
            return false;
        }

        $targets = $this->targetClasses($book);
        if (in_array('all', $targets, true)) {
            return true;
        }
        if (! $user->class_id) {
            // Siswa tanpa kelas hanya bisa mengakses buku umum ("all").
            return false;
        }
        $classId = (string) $user->class_id;
        if (in_array($classId, $targets, true)) {
            return true;
        }

        // Dukung juga target berupa nama kelas (mis. "5A") atau wildcard ("5*").
        try {
            $className = DB::table('classes')->where('id', $user->class_id)->value('name');
        } catch (\Throwable) {
            $className = null;
        }
        if ($className) {
            foreach ($targets as $target) {
                if ($target === $className) {
                    return true;
                }
                if (str_contains($target, '*') && \Illuminate\Support\Str::is($target, $className)) {
                    return true;
                }
            }
        }

        return false;
    }

    // ------------------------------------------------------------------
    // Fines & overdue
    // ------------------------------------------------------------------

    public function effectiveFinePerDay(LibraryBook $book): float
    {
        if ($book->fine_per_day !== null && (float) $book->fine_per_day > 0) {
            return (float) $book->fine_per_day;
        }

        return (float) $this->getSetting('physical_fine_per_day', 0);
    }

    public function isFineEnabledForBook(LibraryBook $book): bool
    {
        if ($book->book_type !== 'fisik') {
            return false;
        }
        if (($book->loan_policy ?? 'returnable') !== 'returnable') {
            return false;
        }
        if (! $book->fine_enabled) {
            return false;
        }

        return $this->getBoolSetting('physical_fine_enabled', true);
    }

    /**
     * Hitung denda keterlambatan berdasarkan tanggal acuan (default hari ini).
     * Hanya berlaku untuk buku fisik returnable.
     */
    public function calculateFineForLoan(LibraryLoan $loan, ?Carbon $asOf = null): float
    {
        $book = $loan->resolvedBook();
        if (! $book || ! $loan->due_date || ! $this->isFineEnabledForBook($book)) {
            return 0.0;
        }

        $perDay = $this->effectiveFinePerDay($book);
        if ($perDay <= 0) {
            return 0.0;
        }

        $reference = ($asOf ?? now())->copy()->startOfDay();
        $due = Carbon::parse($loan->due_date)->startOfDay();
        if ($reference->lte($due)) {
            return 0.0;
        }

        $days = (int) $due->diffInDays($reference);
        $amount = $perDay * $days;

        $max = (float) $this->getSetting('physical_fine_max', 0);
        if ($max > 0 && $amount > $max) {
            $amount = $max;
        }

        return round($amount, 2);
    }

    /**
     * Sinkronisasi status terlambat & denda berjalan untuk peminjaman fisik aktif.
     */
    public function syncOverdueLoans(): int
    {
        $today = now()->startOfDay();
        $updated = 0;

        $loans = LibraryLoan::with(['copy.book', 'book'])
            ->where('loan_type', 'fisik')
            ->where('status', 'active')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today->toDateString())
            ->get();

        foreach ($loans as $loan) {
            $book = $loan->resolvedBook();
            if (! $book || ($book->loan_policy ?? 'returnable') !== 'returnable') {
                // On-site / indefinite tidak otomatis terlambat.
                continue;
            }
            $loan->status = 'overdue';
            $loan->save();
            $updated++;

            if ($this->isFineEnabledForBook($book)) {
                $amount = $this->calculateFineForLoan($loan);
                if ($amount > 0) {
                    LibraryFine::updateOrCreate(
                        ['loan_id' => $loan->id],
                        [
                            'amount' => $amount,
                            'due_date' => $loan->due_date,
                            'calculated_at' => $today->toDateString(),
                            'status' => 'unpaid',
                        ]
                    );
                }
            }
        }

        return $updated;
    }

    // ------------------------------------------------------------------
    // Loans
    // ------------------------------------------------------------------

    public function activeLoanCountForStudent(int $studentId): int
    {
        return LibraryLoan::where('student_user_id', $studentId)
            ->whereIn('status', ['active', 'overdue'])
            ->where(function ($q) {
                $q->where('loan_type', 'fisik')
                    ->orWhereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();
    }

    /**
     * Buat peminjaman baru (fisik atau digital).
     *
     * @param array{student_id:int, copy_id?:int|null, book_id?:int|null, loan_type?:string, notes?:string|null} $data
     * @throws \RuntimeException
     */
    public function createLoan(array $data, User $actor): LibraryLoan
    {
        $student = User::find($data['student_id'] ?? null);
        if (! $student || ! $student->is_active) {
            throw new \RuntimeException('Peminjam tidak valid atau tidak aktif.');
        }
        if ($this->isParent($student)) {
            throw new \RuntimeException('Akun orang tua/wali tidak dapat meminjam buku perpustakaan.');
        }
        if (! $this->hasLibraryAccess($student)) {
            throw new \RuntimeException('Akses perpustakaan pengguna ini sedang dinonaktifkan.');
        }
        if (! $this->canManageLoans($actor) && (int) $student->id !== (int) $actor->id) {
            throw new \RuntimeException('Anda hanya dapat meminjam untuk diri sendiri.');
        }

        $loanType = $data['loan_type'] ?? 'fisik';
        if (! in_array($loanType, ['fisik', 'digital'], true)) {
            throw new \RuntimeException('Jenis peminjaman tidak valid.');
        }

        if ($this->activeLoanCountForStudent((int) $student->id) >= self::MAX_ACTIVE_LOANS_PER_STUDENT) {
            throw new \RuntimeException('Peminjam sudah memiliki maksimal '.self::MAX_ACTIVE_LOANS_PER_STUDENT.' peminjaman aktif.');
        }

        $copy = null;
        $book = null;
        if ($loanType === 'fisik') {
            $copy = LibraryCopy::with('book')->find($data['copy_id'] ?? null);
            if (! $copy || ! $copy->book) {
                throw new \RuntimeException('Salinan buku tidak ditemukan.');
            }
            $book = $copy->book;
            if ($book->book_type !== 'fisik') {
                throw new \RuntimeException('Buku digital tidak dapat dipinjam sebagai buku fisik.');
            }
            if ($book->status !== 'active') {
                throw new \RuntimeException('Buku tidak aktif.');
            }
            if (($book->loan_policy ?? 'returnable') === 'on_site_only') {
                throw new \RuntimeException('Buku ini hanya boleh dibaca di tempat (on-site).');
            }
            if (($book->loan_policy ?? 'returnable') === 'indefinite' && $this->getBoolSetting('physical_indefinite_requires_approval', true) && ! $this->permissions->allows($actor, 'library.loans.manage')) {
                throw new \RuntimeException('Peminjaman tanpa jatuh tempo membutuhkan persetujuan petugas.');
            }
            if ($copy->status !== 'available') {
                throw new \RuntimeException('Salinan buku sedang tidak tersedia.');
            }
        } else {
            $book = LibraryBook::find($data['book_id'] ?? null);
            if (! $book || $book->book_type !== 'digital') {
                throw new \RuntimeException('Buku digital tidak ditemukan.');
            }
            if ($book->status !== 'active') {
                throw new \RuntimeException('Buku tidak aktif.');
            }
            if (! $book->digital_file_path) {
                throw new \RuntimeException('Berkas digital buku belum tersedia.');
            }
            $activeDigital = LibraryLoan::where('book_id', $book->id)
                ->where('loan_type', 'digital')
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count();
            if ($activeDigital >= max(0, (int) $book->digital_license_count)) {
                throw new \RuntimeException('Lisensi digital buku sedang penuh.');
            }
        }

        if (! $this->canAccessBookByClass($book, $student)) {
            throw new \RuntimeException('Buku ini tidak tersedia untuk kelas peminjam tersebut.');
        }

        if ($loanType === 'fisik' && $copy->status !== 'available') {
            throw new \RuntimeException('Salinan buku sedang tidak tersedia.');
        }

        return DB::transaction(function () use ($book, $copy, $student, $loanType, $data, $actor) {
            $today = now();
            $policy = $book->loan_policy ?? 'returnable';

            if ($loanType === 'fisik') {
                if ($policy === 'indefinite') {
                    $dueDate = null;
                } else {
                    $days = max(1, $this->getIntSetting('physical_loan_duration_days', 7));
                    $dueDate = $today->copy()->addDays($days)->toDateString();
                }
            } else {
                $days = max(1, $this->getIntSetting('digital_access_duration_days', 7));
                $dueDate = $today->copy()->addDays($days)->toDateString();
            }

            $loan = LibraryLoan::create([
                'book_id' => $book->id,
                'copy_id' => $copy?->id,
                'student_user_id' => $student->id,
                'loan_type' => $loanType,
                'loan_date' => $today->toDateString(),
                'due_date' => $dueDate,
                'started_at' => $loanType === 'digital' ? $today : null,
                'expires_at' => $loanType === 'digital' ? $today->copy()->addDays(max(1, $this->getIntSetting('digital_access_duration_days', 7))) : null,
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            if ($copy) {
                $copy->status = 'loaned';
                $copy->save();
            }

            return $loan;
        });
    }

    /**
     * Proses pengembalian buku fisik. Buku kembali TIDAK otomatis melunasi denda.
     *
     * @param array{return_date?:string, condition_notes?:string|null} $data
     * @throws \RuntimeException
     */
    public function processReturn(LibraryLoan $loan, array $data, User $actor): LibraryLoan
    {
        if ($loan->loan_type !== 'fisik') {
            throw new \RuntimeException('Peminjaman digital tidak diproses melalui pengembalian fisik.');
        }
        if (! in_array($loan->status, ['active', 'overdue'], true)) {
            throw new \RuntimeException('Peminjaman ini sudah tidak aktif.');
        }

        $returnDate = Carbon::parse($data['return_date'] ?? now()->toDateString())->startOfDay();
        if ($returnDate->gt(now()->startOfDay())) {
            throw new \RuntimeException('Tanggal pengembalian tidak boleh di masa depan.');
        }
        if ($returnDate->lt(Carbon::parse($loan->loan_date)->startOfDay())) {
            throw new \RuntimeException('Tanggal pengembalian tidak boleh sebelum tanggal pinjam.');
        }

        return DB::transaction(function () use ($loan, $data, $returnDate, $actor) {
            $loan->return_date = $returnDate->toDateString();
            $loan->status = 'returned';
            if (! empty($data['condition_notes'])) {
                $loan->notes = trim(((string) $loan->notes).' | Kembali: '.$data['condition_notes']);
            }
            $loan->save();

            if ($loan->copy_id) {
                $copy = LibraryCopy::find($loan->copy_id);
                if ($copy) {
                    $copy->status = 'available';
                    $copy->save();
                }
            }

            $book = $loan->resolvedBook();
            if ($book && $this->isFineEnabledForBook($book)) {
                $amount = $this->calculateFineForLoan($loan, $returnDate);
                $fine = LibraryFine::where('loan_id', $loan->id)->first();
                if ($amount > 0) {
                    if ($fine) {
                        if ($fine->status === 'unpaid') {
                            $fine->amount = $amount;
                            $fine->calculated_at = $returnDate->toDateString();
                            $fine->save();
                        }
                    } else {
                        LibraryFine::create([
                            'loan_id' => $loan->id,
                            'amount' => $amount,
                            'due_date' => $loan->due_date,
                            'calculated_at' => $returnDate->toDateString(),
                            'status' => 'unpaid',
                        ]);
                    }
                } elseif ($fine && $fine->status === 'unpaid') {
                    $fine->amount = 0;
                    $fine->calculated_at = $returnDate->toDateString();
                    $fine->save();
                }
            }

            return $loan->fresh(['copy.book', 'book', 'student', 'fine']);
        });
    }

    // ------------------------------------------------------------------
    // Digital access
    // ------------------------------------------------------------------

    public function isDigitalLoanExpired(LibraryLoan $loan): bool
    {
        if ($loan->loan_type !== 'digital') {
            return false;
        }

        return $loan->expires_at !== null && $loan->expires_at->isPast();
    }

    public function canAccessDigitalLoan(LibraryLoan $loan, User $user): bool
    {
        if ($loan->loan_type !== 'digital' || $loan->status !== 'active') {
            return false;
        }
        if ($this->isDigitalLoanExpired($loan)) {
            return false;
        }
        if ($this->canManageLoans($user)) {
            return true;
        }

        return (int) $loan->student_user_id === (int) $user->id
            && $this->permissions->allows($user, 'library.loans.view');
    }

    public function canDownloadDigital(LibraryBook $book): bool
    {
        if (! $this->getBoolSetting('digital_allow_download', true)) {
            return false;
        }
        if (($book->download_policy ?? 'allow') !== 'allow') {
            return false;
        }

        return true;
    }

    // ------------------------------------------------------------------
    // Keanggotaan / akses perpustakaan
    // ------------------------------------------------------------------

    public function latestAccessAction(User $user): ?string
    {
        return LibraryAccessHistory::where('user_id', $user->id)
            ->orderByDesc('action_date')
            ->orderByDesc('id')
            ->value('action');
    }

    public function hasLibraryAccess(User $user): bool
    {
        $latest = $this->latestAccessAction($user);
        if ($latest === null) {
            return true;
        }

        return in_array($latest, ['activate', 're_enroll'], true);
    }

    /**
     * @param string $action activate|deactivate|graduate|withdraw|re_enroll|transfer
     */
    public function logAccessAction(User $user, string $action, ?string $reason, User $actor): LibraryAccessHistory
    {
        if (! in_array($action, ['activate', 'deactivate', 'graduate', 'withdraw', 're_enroll', 'transfer'], true)) {
            throw new \RuntimeException('Aksi akses tidak valid.');
        }

        $blocking = ['deactivate', 'graduate', 'withdraw', 'transfer'];
        if (in_array($action, $blocking, true)) {
            $activeLoans = LibraryLoan::where('student_user_id', $user->id)
                ->whereIn('status', ['active', 'overdue'])
                ->count();
            if ($activeLoans > 0) {
                throw new \RuntimeException('Anggota masih memiliki '.$activeLoans.' peminjaman aktif. Selesaikan pengembalian terlebih dahulu.');
            }
        }

        return LibraryAccessHistory::create([
            'user_id' => $user->id,
            'action' => $action,
            'action_date' => now()->toDateString(),
            'reason' => $reason,
            'created_by' => $actor->id,
        ]);
    }

    // ------------------------------------------------------------------
    // Labels
    // ------------------------------------------------------------------

    public function getLoanStatusLabel(string $status): string
    {
        return [
            'active' => 'Aktif',
            'returned' => 'Sudah Kembali',
            'overdue' => 'Terlambat',
            'lost' => 'Hilang',
            'waived' => 'Dibebaskan',
        ][$status] ?? $status;
    }

    public function getBookStatusLabel(string $status): string
    {
        return [
            'active' => 'Aktif',
            'retired' => 'Dicairkan',
            'lost' => 'Hilang',
            'damaged' => 'Rusak',
        ][$status] ?? $status;
    }

    public function getLoanPolicyLabel(?string $policy): string
    {
        return [
            'returnable' => 'Returnable (bisa dipinjam, ada jatuh tempo)',
            'on_site_only' => 'On Site Only (baca di tempat)',
            'indefinite' => 'Indefinite (tanpa jatuh tempo)',
        ][$policy ?? 'returnable'] ?? (string) $policy;
    }

    public function getLoanPolicyDescription(string $policy): string
    {
        return [
            'returnable' => 'Bisa dipinjam dengan jatuh tempo dan denda keterlambatan.',
            'on_site_only' => 'Bisa dibaca di tempat saja, tidak boleh diambil pulang.',
            'indefinite' => 'Pinjam tanpa jatuh tempo, butuh persetujuan khusus petugas.',
        ][$policy] ?? 'Tidak diketahui';
    }
}
