<?php

namespace App\Http\Controllers;

use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryLoan;
use App\Models\User;
use App\Support\Audit;
use App\Support\LibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class LibraryLoansController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $this->library->syncOverdueLoans();

        $query = LibraryLoan::with(['student', 'copy.book', 'book', 'fine']);
        $canManage = $this->library->canManageLoans($user);

        if (! $canManage) {
            // Peminjam hanya melihat riwayat peminjaman miliknya sendiri.
            $query->where('student_user_id', $user->id);
        } else {
            if ($request->filled('student_id')) {
                $query->where('student_user_id', $request->input('student_id'));
            }
            if ($request->filled('student_search')) {
                $search = trim((string) $request->input('student_search'));
                $query->whereHas('student', function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('identifier', 'like', "%{$search}%");
                });
            }
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'expired_digital') {
                $query->where('loan_type', 'digital')->where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now());
            } else {
                $query->where('status', $status);
            }
        }
        if ($request->filled('loan_type')) {
            $query->where('loan_type', $request->input('loan_type'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('loan_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('loan_date', '<=', $request->input('date_to'));
        }

        $loans = $query->latest('loan_date')->latest('id')->paginate(20)->withQueryString();

        return view('library.loans.index', compact('loans', 'canManage'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $canManage = $this->library->canManageLoans($user);
        $isStudent = $this->library->isStudent($user);

        $students = $canManage
            ? $this->library->eligibleBorrowers()
            : collect([$user]);

        $copies = LibraryCopy::with('book')
            ->where('status', 'available')
            ->whereHas('book', function ($q) {
                $q->where('status', 'active')
                    ->where('book_type', 'fisik')
                    ->whereIn('loan_policy', ['returnable', 'indefinite']);
            })
            ->orderBy('book_id')
            ->get();

        $digitalBooks = LibraryBook::where('status', 'active')
            ->where('book_type', 'digital')
            ->whereNotNull('digital_file_path')
            ->orderBy('title')
            ->get();

        return view('library.loans.create', compact('students', 'copies', 'digitalBooks', 'isStudent', 'canManage'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $canManage = $this->library->canManageLoans($user);

        $rules = [
            'student_id' => ($canManage ? 'required' : 'nullable').'|exists:users,id',
            'loan_type' => 'required|in:fisik,digital',
            'copy_id' => 'nullable|required_if:loan_type,fisik|exists:library_copies,id',
            'book_id' => 'nullable|required_if:loan_type,digital|exists:library_books,id',
            'notes' => 'nullable|string|max:500',
        ];
        $validated = $request->validate($rules);

        $studentId = $canManage ? (int) $validated['student_id'] : (int) $user->id;

        try {
            $loan = $this->library->createLoan([
                'student_id' => $studentId,
                'loan_type' => $validated['loan_type'],
                'copy_id' => $validated['copy_id'] ?? null,
                'book_id' => $validated['book_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ], $user);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log($request, 'library.loan.created', 'library_loan', $loan->id, [
            'student_user_id' => $loan->student_user_id,
            'loan_type' => $loan->loan_type,
            'book_id' => $loan->book_id,
            'copy_id' => $loan->copy_id,
        ]);

        return redirect()->route('library.loans.show', $loan)
            ->with('success', 'Peminjaman berhasil dibuat. Jatuh tempo: '.($loan->due_date ? $loan->due_date->format('d M Y') : 'tanpa jatuh tempo'));
    }

    public function show(LibraryLoan $loan)
    {
        $this->authorize('viewLoan', $loan);
        $loan->load(['student', 'copy.book', 'book', 'fine']);

        $canReturn = Gate::forUser(auth()->user())->allows('returnLoan', $loan);
        $canReadDigital = $this->library->canAccessDigitalLoan($loan, auth()->user());
        $digitalExpired = $loan->loan_type === 'digital' && $this->library->isDigitalLoanExpired($loan);
        $canDownloadDigital = $canReadDigital && $loan->book && $this->library->canDownloadDigital($loan->book);

        return view('library.loans.show', compact('loan', 'canReturn', 'canReadDigital', 'digitalExpired', 'canDownloadDigital'));
    }

    public function processReturn(Request $request, LibraryLoan $loan)
    {
        $this->authorize('returnLoan', $loan);

        $validated = $request->validate([
            'return_date' => 'required|date|before_or_equal:today',
            'condition_notes' => 'nullable|string|max:500',
        ]);

        try {
            $loan = $this->library->processReturn($loan, [
                'return_date' => $validated['return_date'],
                'condition_notes' => $validated['condition_notes'] ?? null,
            ], auth()->user());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log($request, 'library.loan.returned', 'library_loan', $loan->id, [
            'return_date' => $loan->return_date?->toDateString(),
            'has_fine' => (bool) $loan->fine,
        ]);

        $message = 'Buku berhasil dikembalikan.';
        if ($loan->fine && $loan->fine->status === 'unpaid' && (float) $loan->fine->amount > 0) {
            $message .= ' Masih terdapat denda belum lunas sebesar Rp '.number_format((float) $loan->fine->amount, 0, ',', '.').'.';
        }

        return redirect()->route('library.loans.show', $loan)->with('success', $message);
    }

    /**
     * Baca buku digital (inline) untuk peminjaman aktif yang belum kedaluwarsa.
     */
    public function readDigital(Request $request, LibraryLoan $loan)
    {
        $this->authorize('viewLoan', $loan);
        if (! $this->library->canAccessDigitalLoan($loan, auth()->user())) {
            abort(403, 'Akses buku digital tidak tersedia atau masa akses telah berakhir.');
        }
        $book = $loan->book;
        $path = $book?->digital_file_path;
        if (! $book || ! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Berkas buku digital tidak ditemukan.');
        }

        Audit::log($request, 'library.digital.read', 'library_loan', $loan->id, ['book_id' => $book->id]);

        $absolute = Storage::disk('local')->path($path);
        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';

        return response()->file($absolute, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($book->digital_file_name ?: basename($path)).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Unduh buku digital bila kebijakan global & per buku mengizinkan.
     */
    public function downloadDigital(Request $request, LibraryLoan $loan)
    {
        $this->authorize('viewLoan', $loan);
        if (! $this->library->canAccessDigitalLoan($loan, auth()->user())) {
            abort(403, 'Akses buku digital tidak tersedia atau masa akses telah berakhir.');
        }
        $book = $loan->book;
        if (! $book || ! $this->library->canDownloadDigital($book)) {
            abort(403, 'Unduh buku digital ini tidak diizinkan.');
        }
        $path = $book->digital_file_path;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Berkas buku digital tidak ditemukan.');
        }

        Audit::log($request, 'library.digital.downloaded', 'library_loan', $loan->id, ['book_id' => $book->id]);

        return Storage::disk('local')->download($path, $book->digital_file_name ?: basename($path));
    }
}
