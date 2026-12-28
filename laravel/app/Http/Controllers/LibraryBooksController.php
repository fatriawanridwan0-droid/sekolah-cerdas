<?php

namespace App\Http\Controllers;

use App\Jobs\LibraryUploadJob as LibraryUploadQueueJob;
use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryUploadJob as LibraryUploadRecord;
use App\Support\Audit;
use App\Support\LibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LibraryBooksController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = LibraryBook::query();

        $status = $request->input('status', 'active');
        if ($user->role === 'admin' || Gate::forUser($user)->allows('library.books.edit')) {
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            } else {
                $query->where('status', 'active');
            }
        } else {
            $query->where('status', 'active');
        }

        if ($request->filled('book_type')) {
            $query->where('book_type', $request->input('book_type'));
        }
        if ($request->filled('loan_policy')) {
            $query->where('loan_policy', $request->input('loan_policy'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }
        if ($request->filled('target_class')) {
            $tc = (string) $request->input('target_class');
            $query->where(function ($q) use ($tc) {
                $q->whereNull('target_classes')
                    ->orWhere('target_classes', '')
                    ->orWhere('target_classes', 'like', '%"all"%')
                    ->orWhere('target_classes', 'like', '%"'.$tc.'"%');
            });
        }

        if ($this->library->isStudent($user)) {
            // Siswa hanya melihat buku yang ditargetkan untuk kelasnya (atau semua kelas).
            $classId = $user->class_id ? (string) $user->class_id : null;
            $className = null;
            if ($user->class_id) {
                $className = DB::table('classes')->where('id', $user->class_id)->value('name');
            }
            $query->where(function ($q) use ($classId, $className) {
                $q->whereNull('target_classes')
                    ->orWhere('target_classes', '')
                    ->orWhere('target_classes', 'all')
                    ->orWhere('target_classes', 'like', '%"all"%');
                if ($classId !== null) {
                    $q->orWhere('target_classes', 'like', '%"'.$classId.'"%');
                }
                if ($className) {
                    $q->orWhere('target_classes', 'like', '%"'.$className.'"%');
                }
            });
        }

        $books = $query->latest('created_at')->paginate(20)->withQueryString();

        foreach ($books as $book) {
            $book->setAttribute('available_copies', $book->isPhysical()
                ? LibraryCopy::where('book_id', $book->id)->where('status', 'available')->count()
                : max(0, (int) $book->digital_license_count - $this->activeDigitalLoans($book->id)));
        }

        $uploadJobs = LibraryUploadRecord::where('user_id', $user->id)
            ->latest('id')
            ->take(8)
            ->get();

        return view('library.books.index', compact('books', 'uploadJobs'));
    }

    private function activeDigitalLoans(int $bookId): int
    {
        return DB::table('library_loans')
            ->where('book_id', $bookId)
            ->where('loan_type', 'digital')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();
    }

    public function create()
    {
        $classes = DB::table('classes')->orderBy('name')->get(['id', 'name']);

        return view('library.books.create', compact('classes'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateBook($request, true);
        $targetClasses = $this->parseTargetClasses($request);
        $user = auth()->user();

        if ($validated['book_type'] === 'digital') {
            $file = $request->file('digital_file');
            $tempName = Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension() ?: 'bin');
            $tempPath = $file->storeAs('library/tmp', $tempName, 'local');
            if (! $tempPath) {
                return back()->withInput()->with('error', 'Gagal menyimpan berkas sementara. Coba lagi.');
            }

            $record = LibraryUploadRecord::create([
                'user_id' => $user->id,
                'original_name' => $file->getClientOriginalName(),
                'temp_path' => $tempPath,
                'book_type' => 'digital',
                'status' => 'pending',
                'metadata' => [
                    'title' => $validated['title'],
                    'author' => $validated['author'] ?? null,
                    'publisher' => $validated['publisher'] ?? null,
                    'isbn' => $validated['isbn'] ?? null,
                    'category' => $validated['category'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'loan_policy' => $validated['loan_policy'] ?? 'returnable',
                    'digital_license_count' => (int) ($validated['digital_license_count'] ?? 1) ?: 1,
                    'download_policy' => $validated['download_policy'] ?? 'allow',
                    'target_classes' => json_decode($targetClasses, true) ?: ['all'],
                ],
            ]);

            LibraryUploadQueueJob::dispatch($record->id);
            Audit::log($request, 'library.book.upload_queued', 'library_upload_job', $record->id, [
                'book_type' => 'digital',
                'original_name' => $record->original_name,
            ]);

            return redirect()->route('library.books.index')
                ->with('success', "Unggah buku digital '{$validated['title']}' diproses di latar belakang. Anda dapat melanjutkan aktivitas lain; status unggahan tampil di halaman katalog.");
        }

        // Buku fisik: simpan langsung + buat salinan.
        $book = DB::transaction(function () use ($validated, $targetClasses, $user, $request) {
            $policy = $validated['loan_policy'] ?? 'returnable';
            $copyCount = max(1, (int) ($validated['physical_copy_count'] ?? 1));

            $book = LibraryBook::create([
                'title' => $validated['title'],
                'author' => $validated['author'] ?? null,
                'publisher' => $validated['publisher'] ?? null,
                'isbn' => $validated['isbn'] ?? null,
                'category' => $validated['category'] ?? null,
                'description' => $validated['description'] ?? null,
                'book_type' => 'fisik',
                'status' => 'active',
                'loan_policy' => $policy,
                'physical_copy_count' => $copyCount,
                'digital_license_count' => 0,
                'fine_per_day' => $validated['fine_per_day'] ?? null,
                'fine_enabled' => $policy === 'returnable' ? $request->boolean('fine_enabled', true) : false,
                'target_classes' => $targetClasses,
                'download_policy' => 'deny',
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            for ($i = 1; $i <= $copyCount; $i++) {
                $this->createCopyRecord($book, $i);
            }
            $book->physical_copy_count = $book->copies()->count();
            $book->save();

            return $book;
        });

        Audit::log($request, 'library.book.created', 'library_book', $book->id, [
            'title' => $book->title,
            'book_type' => $book->book_type,
            'copies' => $book->physical_copy_count,
        ]);

        return redirect()->route('library.books.show', $book)
            ->with('success', "Buku '{$book->title}' berhasil ditambahkan.");
    }

    public function show(LibraryBook $book)
    {
        $this->authorize('viewBook', $book);
        $user = auth()->user();

        $copies = $book->copies()->with(['loans' => function ($q) {
            $q->whereIn('status', ['active', 'overdue'])->with('student');
        }])->orderBy('copy_number')->get();

        $canAccess = $this->library->canAccessBookByClass($book, $user);
        $availableCopies = $copies->where('status', 'available')->count();
        $digitalAvailable = $this->activeDigitalLoans($book->id) < (int) $book->digital_license_count;

        $myActiveLoan = null;
        if ($book->isDigital()) {
            $myActiveLoan = \App\Models\LibraryLoan::where('book_id', $book->id)
                ->where('loan_type', 'digital')
                ->where('student_user_id', $user->id)
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->latest('id')
                ->first();
        }

        $classNames = DB::table('classes')->pluck('name', 'id');
        $canManageLoans = $this->library->canManageLoans($user);
        $borrowers = $book->isDigital() && $canManageLoans
            ? $this->library->eligibleBorrowers()
            : collect();

        return view('library.books.show', compact('book', 'copies', 'canAccess', 'availableCopies', 'digitalAvailable', 'myActiveLoan', 'classNames', 'canManageLoans', 'borrowers'));
    }

    public function edit(LibraryBook $book)
    {
        $this->authorize('updateBook', $book);
        $classes = DB::table('classes')->orderBy('name')->get(['id', 'name']);
        $targetClasses = $book->targetClassList();

        return view('library.books.edit', compact('book', 'classes', 'targetClasses'));
    }

    public function update(Request $request, LibraryBook $book)
    {
        $this->authorize('updateBook', $book);
        $validated = $this->validateBook($request, false, $book);
        $targetClasses = $this->parseTargetClasses($request);
        $user = auth()->user();

        try {
            DB::transaction(function () use ($book, $validated, $targetClasses, $request, $user) {
                $policy = $validated['loan_policy'] ?? $book->loan_policy;

                $book->fill([
                    'title' => $validated['title'] ?? $book->title,
                    'author' => array_key_exists('author', $validated) ? $validated['author'] : $book->author,
                    'publisher' => array_key_exists('publisher', $validated) ? $validated['publisher'] : $book->publisher,
                    'isbn' => array_key_exists('isbn', $validated) ? $validated['isbn'] : $book->isbn,
                    'category' => array_key_exists('category', $validated) ? $validated['category'] : $book->category,
                    'description' => array_key_exists('description', $validated) ? $validated['description'] : $book->description,
                    'loan_policy' => $policy,
                    'fine_enabled' => $book->isPhysical() && $policy === 'returnable'
                        ? $request->boolean('fine_enabled')
                        : false,
                    'fine_per_day' => array_key_exists('fine_per_day', $validated) ? $validated['fine_per_day'] : $book->fine_per_day,
                    'target_classes' => $targetClasses,
                    'updated_by' => $user->id,
                ]);

                if ($book->isDigital()) {
                    if (array_key_exists('digital_license_count', $validated) && $validated['digital_license_count'] !== null) {
                        $book->digital_license_count = max(0, (int) $validated['digital_license_count']);
                    }
                    if (array_key_exists('download_policy', $validated) && $validated['download_policy']) {
                        $book->download_policy = $validated['download_policy'];
                    }
                }

                if ($book->isPhysical() && array_key_exists('physical_copy_count', $validated) && $validated['physical_copy_count'] !== null) {
                    $this->syncPhysicalCopies($book, (int) $validated['physical_copy_count']);
                }

                $book->save();
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log($request, 'library.book.updated', 'library_book', $book->id, [
            'title' => $book->title,
        ]);

        return redirect()->route('library.books.show', $book)
            ->with('success', "Buku '{$book->title}' berhasil diperbarui.");
    }

    public function destroy(Request $request, LibraryBook $book)
    {
        $this->authorize('deleteBook', $book);
        $book->status = 'retired';
        $book->updated_by = auth()->id();
        $book->save();

        Audit::log($request, 'library.book.retired', 'library_book', $book->id, ['title' => $book->title]);

        return redirect()->route('library.books.index')
            ->with('success', "Buku '{$book->title}' telah dinonaktifkan (retired).");
    }

    // ------------------------------------------------------------------
    // Background upload status / retry / dismiss
    // ------------------------------------------------------------------

    public function uploadStatus(LibraryUploadRecord $upload)
    {
        $this->authorizeUpload($upload);

        return response()->json([
            'id' => $upload->id,
            'status' => $upload->status,
            'status_label' => $upload->statusLabel(),
            'error' => $upload->error,
            'book_id' => $upload->book_id,
            'book_url' => $upload->book_id ? route('library.books.show', $upload->book_id) : null,
            'original_name' => $upload->original_name,
        ]);
    }

    public function retryUpload(Request $request, LibraryUploadRecord $upload)
    {
        $this->authorizeUpload($upload);
        if ($upload->status === 'completed') {
            return back()->with('error', 'Unggahan ini sudah selesai.');
        }
        if (in_array($upload->status, ['pending', 'processing'], true)) {
            return back()->with('info', 'Unggahan masih diproses.');
        }

        $upload->status = 'pending';
        $upload->error = null;
        $upload->save();
        LibraryUploadQueueJob::dispatch($upload->id);
        Audit::log($request, 'library.book.upload_retried', 'library_upload_job', $upload->id);

        return back()->with('success', 'Unggahan diantrekan ulang.');
    }

    public function dismissUpload(Request $request, LibraryUploadRecord $upload)
    {
        $this->authorizeUpload($upload);
        if (in_array($upload->status, ['pending', 'processing'], true)) {
            return back()->with('error', 'Unggahan yang masih berjalan belum dapat dihapus.');
        }
        if ($upload->status === 'failed' && $upload->temp_path) {
            Storage::disk('local')->delete($upload->temp_path);
        }
        $upload->delete();

        return back()->with('success', 'Entri unggahan dihapus.');
    }

    private function authorizeUpload(LibraryUploadRecord $upload): void
    {
        $user = auth()->user();
        $allowed = (int) $upload->user_id === (int) $user->id
            || Gate::forUser($user)->allows('library.books.edit')
            || Gate::forUser($user)->allows('library.books.create');
        abort_unless($allowed, 403);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function validateBook(Request $request, bool $creating, ?LibraryBook $book = null): array
    {
        $required = $creating ? 'required' : 'sometimes|required';
        $type = $creating ? $request->input('book_type') : ($book?->book_type ?? $request->input('book_type'));

        $rules = [
            'title' => $required.'|string|max:200',
            'author' => 'nullable|string|max:200',
            'publisher' => 'nullable|string|max:200',
            'isbn' => 'nullable|string|max:30',
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:5000',
            'book_type' => $creating ? 'required|in:fisik,digital' : 'sometimes|in:fisik,digital',
            'loan_policy' => 'nullable|in:returnable,on_site_only,indefinite',
            'physical_copy_count' => 'nullable|integer|min:0|max:500',
            'digital_license_count' => 'nullable|integer|min:0|max:500',
            'fine_per_day' => 'nullable|numeric|min:0|max:100000000',
            'fine_enabled' => 'nullable|boolean',
            'target_classes' => 'nullable|array',
            'target_classes.*' => 'nullable|string|max:50',
            'download_policy' => 'nullable|in:allow,deny,approval',
        ];

        if ($creating && $type === 'digital') {
            $rules['digital_file'] = 'required|file|extensions:pdf,epub|max:20480';
        }

        $validated = $request->validate($rules);
        // Normalisasi: buang target_classes mentah (diproses terpisah).
        unset($validated['target_classes']);

        return $validated;
    }

    private function parseTargetClasses(Request $request): string
    {
        $input = $request->input('target_classes', []);
        if (! is_array($input)) {
            $input = [$input];
        }
        $list = [];
        foreach ($input as $v) {
            $v = trim((string) $v);
            if ($v !== '') {
                $list[] = $v;
            }
        }
        if ($list === [] || in_array('all', $list, true)) {
            return 'all';
        }

        return json_encode(array_values(array_unique($list)), JSON_UNESCAPED_UNICODE);
    }

    private function createCopyRecord(LibraryBook $book, int $seq): LibraryCopy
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

    private function syncPhysicalCopies(LibraryBook $book, int $target): void
    {
        $current = $book->copies()->count();
        if ($target > $current) {
            for ($i = $current + 1; $i <= $target; $i++) {
                $this->createCopyRecord($book, $i);
            }
        } elseif ($target < $current) {
            $need = $current - $target;
            $removable = $book->copies()
                ->where('status', 'available')
                ->whereDoesntHave('loans')
                ->orderByDesc('id')
                ->take($need)
                ->get();
            if ($removable->count() < $need) {
                throw new \RuntimeException('Jumlah salinan tidak dapat dikurangi karena masih ada salinan yang dipinjam atau memiliki riwayat peminjaman.');
            }
            foreach ($removable as $copy) {
                $copy->delete();
            }
        }
        $book->physical_copy_count = $book->copies()->count();
    }
}
