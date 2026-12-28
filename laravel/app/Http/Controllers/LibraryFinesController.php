<?php

namespace App\Http\Controllers;

use App\Models\LibraryFine;
use App\Support\Audit;
use App\Support\LibraryService;
use Illuminate\Http\Request;

class LibraryFinesController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index(Request $request)
    {
        $this->library->syncOverdueLoans();

        $user = auth()->user();
        $canManageFines = $this->library->canManageFines($user);

        $query = LibraryFine::with(['loan.student', 'loan.copy.book', 'loan.book', 'paidBy']);
        $totalsQuery = LibraryFine::query();

        if (! $canManageFines) {
            // Peminjam hanya melihat denda atas peminjamannya sendiri.
            $ownScope = fn ($q) => $q->where('student_user_id', $user->id);
            $query->whereHas('loan', $ownScope);
            $totalsQuery->whereHas('loan', $ownScope);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('loan_id')) {
            $query->where('loan_id', $request->input('loan_id'));
        }
        if ($canManageFines && $request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('loan.student', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('identifier', 'like', "%{$search}%");
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $fines = $query->latest('id')->paginate(20)->withQueryString();
        $unpaidTotal = (clone $totalsQuery)->where('status', 'unpaid')->sum('amount');
        $paidTotal = (clone $totalsQuery)->where('status', 'paid')->sum('amount');

        return view('library.fines.index', compact('fines', 'unpaidTotal', 'paidTotal', 'canManageFines'));
    }

    public function show(LibraryFine $fine)
    {
        $this->authorize('viewFine', $fine);
        $fine->load(['loan.student', 'loan.copy.book', 'loan.book', 'paidBy']);

        return view('library.fines.show', compact('fine'));
    }

    public function pay(Request $request, LibraryFine $fine)
    {
        $this->authorize('payFine', $fine);

        $validated = $request->validate([
            'payment_method' => 'required|in:tunai,transfer,qris,lainnya',
            'transaction_id' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($fine->status === 'paid') {
            return back()->with('error', 'Denda ini sudah dilunasi.');
        }
        if ($fine->status === 'waived') {
            return back()->with('error', 'Denda ini sudah dibebaskan.');
        }

        $fine->status = 'paid';
        $fine->paid_at = now()->toDateString();
        $fine->paid_by = auth()->id();
        $fine->payment_method = $validated['payment_method'];
        $fine->transaction_id = $validated['transaction_id'] ?? null;
        $fine->payment_note = $validated['notes'] ?? null;
        $fine->save();

        Audit::log($request, 'library.fine.paid', 'library_fine', $fine->id, [
            'amount' => (string) $fine->amount,
            'payment_method' => $fine->payment_method,
        ]);

        return redirect()->route('library.fines.show', $fine)
            ->with('success', 'Denda sebesar Rp '.number_format((float) $fine->amount, 0, ',', '.').' berhasil dibayarkan.');
    }
}
