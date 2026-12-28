<?php

namespace App\Http\Controllers;

use App\Models\LibraryBook;
use App\Models\LibraryBudgetProposal;
use App\Models\LibraryBudgetTransaction;
use App\Models\LibraryCopy;
use App\Models\LibraryFine;
use App\Models\LibraryLoan;
use App\Support\LibraryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LibraryDashboardController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index()
    {
        $user = auth()->user();
        $library = $this->library;
        $this->library->syncOverdueLoans();

        $isStudent = $this->library->isStudent($user);
        $canManageLoans = $this->library->canManageLoans($user);
        $personalView = ! $canManageLoans;

        $stats = [
            'total_books' => LibraryBook::where('status', 'active')->count(),
            'physical_books' => LibraryBook::where('status', 'active')->where('book_type', 'fisik')->count(),
            'digital_books' => LibraryBook::where('status', 'active')->where('book_type', 'digital')->count(),
            'total_copies' => LibraryCopy::count(),
            'available_copies' => LibraryCopy::where('status', 'available')->count(),
            'active_loans' => 0,
            'overdue_loans' => 0,
            'unpaid_fines' => 0.0,
            'my_active_loans' => 0,
            'my_unpaid_fines' => 0.0,
            'budget_pending' => 0.0,
            'budget_approved' => 0.0,
            'budget_realized' => 0.0,
        ];

        if ($personalView) {
            $stats['my_active_loans'] = LibraryLoan::where('student_user_id', $user->id)
                ->whereIn('status', ['active', 'overdue'])
                ->count();
            $stats['active_loans'] = $stats['my_active_loans'];
            $stats['my_unpaid_fines'] = (float) LibraryFine::where('status', 'unpaid')
                ->whereHas('loan', fn ($q) => $q->where('student_user_id', $user->id))
                ->sum('amount');
        } else {
            $stats['active_loans'] = LibraryLoan::whereIn('status', ['active', 'overdue'])->count();
            $stats['overdue_loans'] = LibraryLoan::where('status', 'overdue')->count();
            $stats['unpaid_fines'] = (float) LibraryFine::where('status', 'unpaid')->sum('amount');
        }

        if (Gate::forUser($user)->allows('library.report.view')) {
            $stats['budget_pending'] = (float) LibraryBudgetProposal::whereIn('status', ['pending', 'verified'])->sum('amount');
            $stats['budget_approved'] = (float) LibraryBudgetProposal::where('status', 'approved')->sum('amount');
            $stats['budget_realized'] = (float) LibraryBudgetTransaction::where('status', 'completed')->sum('amount');
        }

        $recentLoans = collect();
        if (Gate::forUser($user)->allows('library.loans.view')) {
            $query = LibraryLoan::with(['student', 'copy.book', 'book', 'fine']);
            if (! $canManageLoans) {
                $query->where('student_user_id', $user->id);
            }
            $recentLoans = $query->latest('id')->take(8)->get();
        }

        $canViewBooks = Gate::forUser($user)->allows('library.books.view');
        $recentBooks = $canViewBooks
            ? LibraryBook::where('status', 'active')
                ->latest('id')
                ->take(20)
                ->get()
                ->filter(fn ($book) => $library->canAccessBookByClass($book, $user))
                ->take(5)
                ->values()
            : collect();

        $canViewBudget = Gate::forUser($user)->allows('library.budget.view');
        $pendingProposalCount = $canViewBudget
            ? LibraryBudgetProposal::whereIn('status', ['pending', 'verified'])->count()
            : 0;

        $unpaidFineCount = 0;
        if (Gate::forUser($user)->allows('library.fines.view')) {
            $fineQuery = LibraryFine::where('status', 'unpaid');
            if (! $this->library->canManageFines($user)) {
                $fineQuery->whereHas('loan', fn ($q) => $q->where('student_user_id', $user->id));
            }
            $unpaidFineCount = $fineQuery->count();
        }

        return view('library.dashboard', compact(
            'stats',
            'recentLoans',
            'recentBooks',
            'isStudent',
            'personalView',
            'pendingProposalCount',
            'unpaidFineCount'
        ));
    }
}
