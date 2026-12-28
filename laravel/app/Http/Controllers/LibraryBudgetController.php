<?php

namespace App\Http\Controllers;

use App\Models\LibraryBudgetProposal;
use App\Models\LibraryBudgetTransaction;
use App\Support\Audit;
use App\Support\LibraryService;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LibraryBudgetController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index(Request $request)
    {
        $query = LibraryBudgetProposal::with(['proposedBy', 'verifiedBy', 'approvedBy', 'transactions']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('type')) {
            $query->where('proposal_type', $request->input('type'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $proposals = $query->latest('id')->paginate(20)->withQueryString();

        $transactions = LibraryBudgetTransaction::with(['proposal', 'approvedBy'])
            ->latest('id')
            ->take(20)
            ->get();

        return view('library.budget.index', compact('proposals', 'transactions'));
    }

    public function create()
    {
        return view('library.budget.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:2000',
            'amount' => 'required|numeric|min:1',
            'proposal_type' => 'required|in:buku_baru,penggantian,nonaktifan,sarana',
        ]);

        $proposal = LibraryBudgetProposal::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'amount' => $validated['amount'],
            'proposal_type' => $validated['proposal_type'],
            'status' => 'pending',
            'proposed_by' => auth()->id(),
        ]);

        Audit::log($request, 'library.budget.created', 'library_budget_proposal', $proposal->id, [
            'title' => $proposal->title,
            'amount' => (string) $proposal->amount,
        ]);

        return redirect()->route('library.budget.show', $proposal)
            ->with('success', "Usulan anggaran '{$proposal->title}' dibuat dengan status Pending.");
    }

    public function show(LibraryBudgetProposal $proposal)
    {
        $this->authorize('viewBudget', $proposal);
        $proposal->load(['proposedBy', 'verifiedBy', 'approvedBy', 'transactions']);

        $user = auth()->user();
        $canVerify = Gate::forUser($user)->allows('verifyBudget', $proposal);
        $canApprove = Gate::forUser($user)->allows('approveBudget', $proposal);
        $canReject = Gate::forUser($user)->allows('rejectBudget', $proposal);

        return view('library.budget.show', compact('proposal', 'canVerify', 'canApprove', 'canReject'));
    }

    public function update(Request $request, LibraryBudgetProposal $proposal)
    {
        if ($proposal->status !== 'pending') {
            return back()->with('error', 'Hanya usulan berstatus Pending yang dapat diubah.');
        }
        if ((int) $proposal->proposed_by !== (int) auth()->id() && ! Gate::forUser(auth()->user())->allows('library.budget.reject')) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:2000',
            'amount' => 'required|numeric|min:1',
            'proposal_type' => 'required|in:buku_baru,penggantian,nonaktifan,sarana',
        ]);

        $proposal->fill([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'amount' => $validated['amount'],
            'proposal_type' => $validated['proposal_type'],
        ])->save();

        Audit::log($request, 'library.budget.updated', 'library_budget_proposal', $proposal->id, [
            'title' => $proposal->title,
            'amount' => (string) $proposal->amount,
        ]);

        return redirect()->route('library.budget.show', $proposal)->with('success', 'Usulan anggaran berhasil diperbarui.');
    }

    public function verify(Request $request, LibraryBudgetProposal $proposal)
    {
        $this->authorize('verifyBudget', $proposal);
        $validated = $request->validate(['notes' => 'nullable|string|max:1000']);

        $proposal->status = 'verified';
        $proposal->verified_by = auth()->id();
        $proposal->verified_at = now();
        if (! empty($validated['notes'])) {
            $proposal->approval_note = $validated['notes'];
        }
        $proposal->save();

        Audit::log($request, 'library.budget.verified', 'library_budget_proposal', $proposal->id, ['notes' => $validated['notes'] ?? null]);

        return redirect()->route('library.budget.show', $proposal)->with('success', 'Usulan diverifikasi.');
    }

    public function approve(Request $request, LibraryBudgetProposal $proposal)
    {
        $this->authorize('approveBudget', $proposal);
        $validated = $request->validate(['notes' => 'nullable|string|max:1000']);

        DB::transaction(function () use ($proposal, $validated) {
            $proposal->status = 'approved';
            $proposal->approved_by = auth()->id();
            $proposal->approved_at = now();
            if (! empty($validated['notes'])) {
                $proposal->approval_note = $validated['notes'];
            }
            $proposal->save();

            LibraryBudgetTransaction::firstOrCreate(
                ['proposal_id' => $proposal->id, 'transaction_type' => 'usulan_terima'],
                [
                    'amount' => $proposal->amount,
                    'description' => 'Penerimaan usulan anggaran: '.$proposal->title,
                    'status' => 'approved',
                    'verified_by' => $proposal->verified_by,
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                    'created_by' => auth()->id(),
                ]
            );
        });

        Audit::log($request, 'library.budget.approved', 'library_budget_proposal', $proposal->id, ['notes' => $validated['notes'] ?? null]);

        return redirect()->route('library.budget.show', $proposal)->with('success', 'Usulan disetujui dan transaksi anggaran dibuat.');
    }

    public function reject(Request $request, LibraryBudgetProposal $proposal)
    {
        $this->authorize('rejectBudget', $proposal);
        $validated = $request->validate(['notes' => 'nullable|string|max:1000']);

        $proposal->status = 'rejected';
        $proposal->approval_note = $validated['notes'] ?? $proposal->approval_note;
        $proposal->save();

        Audit::log($request, 'library.budget.rejected', 'library_budget_proposal', $proposal->id, ['notes' => $validated['notes'] ?? null]);

        return redirect()->route('library.budget.show', $proposal)->with('success', 'Usulan ditolak.');
    }

    public function realize(Request $request, LibraryBudgetTransaction $transaction)
    {
        abort_unless(Gate::forUser(auth()->user())->allows('library.budget.realize'), 403);

        if ($transaction->status === 'completed') {
            return back()->with('info', 'Transaksi ini sudah direalisasikan.');
        }
        if (! in_array($transaction->status, ['approved', 'verified'], true)) {
            return back()->with('error', 'Transaksi belum disetujui sehingga belum dapat direalisasikan.');
        }

        $transaction->status = 'completed';
        $transaction->completed_at = now();
        $transaction->save();

        Audit::log($request, 'library.budget.realized', 'library_budget_transaction', $transaction->id, [
            'amount' => (string) $transaction->amount,
        ]);

        return back()->with('success', 'Transaksi ditandai sudah direalisasikan.');
    }

    public function export(Request $request)
    {
        $query = LibraryBudgetTransaction::with(['proposal.proposedBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $transactions = $query->latest('id')->get();

        $headers = ['No', 'Judul Usulan', 'Pengusul', 'Jenis Transaksi', 'Nominal (Rp)', 'Status', 'Tanggal', 'Keterangan'];
        $rows = $transactions->map(fn ($t, $i) => [
            $i + 1,
            $t->proposal?->title ?? '-',
            $t->proposal?->proposedBy?->full_name ?? '-',
            $t->transaction_type,
            (float) $t->amount,
            $t->status,
            optional($t->created_at)->format('Y-m-d'),
            $t->description ?? '',
        ])->all();

        Audit::log($request, 'library.budget.exported', 'library_budget_transaction', null, ['count' => $transactions->count()]);

        return SimpleXlsx::downloadResponse(
            'anggaran-perpustakaan-'.now()->format('Ymd').'.xlsx',
            'Transaksi Anggaran',
            $headers,
            $rows
        );
    }
}
