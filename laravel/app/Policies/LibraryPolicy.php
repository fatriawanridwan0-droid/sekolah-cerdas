<?php

namespace App\Policies;

use App\Models\LibraryBook;
use App\Models\LibraryBudgetProposal;
use App\Models\LibraryCopy;
use App\Models\LibraryFine;
use App\Models\LibraryLoan;
use App\Models\LibrarySetting;
use App\Models\User;
use App\Services\Access\PermissionService;
use App\Support\LibraryService;

class LibraryPolicy
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly LibraryService $library
    ) {
    }

    private function can(User $user, string $permission): bool
    {
        return $this->permissions->allows($user, $permission);
    }

    // ------------------------------------------------------------------
    // Dashboard & settings
    // ------------------------------------------------------------------

    public function viewDashboard(User $user): bool
    {
        return $this->can($user, 'library.dashboard.view');
    }

    public function viewSetting(User $user): bool
    {
        return $this->can($user, 'library.settings.view');
    }

    public function updateSetting(User $user): bool
    {
        return $this->can($user, 'library.settings.edit');
    }

    // ------------------------------------------------------------------
    // Books
    // ------------------------------------------------------------------

    public function viewAnyBook(User $user): bool
    {
        return $this->can($user, 'library.books.view');
    }

    public function viewBook(User $user, LibraryBook $book): bool
    {
        if (! $this->can($user, 'library.books.view')) {
            return false;
        }

        return $this->library->canAccessBookByClass($book, $user)
            || ! $this->library->isStudent($user);
    }

    public function createBook(User $user): bool
    {
        return $this->can($user, 'library.books.create');
    }

    public function updateBook(User $user, LibraryBook $book): bool
    {
        return $this->can($user, 'library.books.edit') && $book->status === 'active';
    }

    public function deleteBook(User $user, LibraryBook $book): bool
    {
        return $this->can($user, 'library.books.delete') && $book->status === 'active';
    }

    public function manageCopies(User $user, ?LibraryCopy $copy = null): bool
    {
        return $this->can($user, 'library.copies.manage');
    }

    // ------------------------------------------------------------------
    // Loans
    // ------------------------------------------------------------------

    public function createLoan(User $user): bool
    {
        return $this->can($user, 'library.loans.create');
    }

    public function viewLoan(User $user, LibraryLoan $loan): bool
    {
        if (! $this->can($user, 'library.loans.view')) {
            return false;
        }
        if ($this->can($user, 'library.loans.manage')) {
            return true;
        }

        // Peminjam non-petugas hanya boleh melihat peminjaman miliknya sendiri.
        return (int) $loan->student_user_id === (int) $user->id;
    }

    public function returnLoan(User $user, LibraryLoan $loan): bool
    {
        if (! in_array($loan->status, ['active', 'overdue'], true)) {
            return false;
        }

        return $this->can($user, 'library.loans.return') || $this->can($user, 'library.loans.manage');
    }

    public function manageLoans(User $user): bool
    {
        return $this->can($user, 'library.loans.manage');
    }

    // ------------------------------------------------------------------
    // Fines
    // ------------------------------------------------------------------

    public function viewAnyFine(User $user): bool
    {
        return $this->can($user, 'library.fines.view');
    }

    public function viewFine(User $user, LibraryFine $fine): bool
    {
        if (! $this->can($user, 'library.fines.view')) {
            return false;
        }
        if ($this->library->canManageFines($user)) {
            return true;
        }

        // Peminjam non-petugas hanya boleh melihat denda atas peminjamannya sendiri.
        return (int) ($fine->loan?->student_user_id) === (int) $user->id;
    }

    public function payFine(User $user, LibraryFine $fine): bool
    {
        // Pembayaran denda dilakukan petugas perpustakaan.
        return $this->can($user, 'library.fines.pay') && $this->library->canManageLoans($user);
    }

    // ------------------------------------------------------------------
    // Budget
    // ------------------------------------------------------------------

    public function viewAnyBudget(User $user): bool
    {
        return $this->can($user, 'library.budget.view');
    }

    public function viewBudget(User $user, LibraryBudgetProposal $proposal): bool
    {
        return $this->can($user, 'library.budget.view');
    }

    public function createBudget(User $user): bool
    {
        return $this->can($user, 'library.budget.create');
    }

    public function verifyBudget(User $user, LibraryBudgetProposal $proposal): bool
    {
        return $this->can($user, 'library.budget.verify') && $proposal->status === 'pending';
    }

    public function approveBudget(User $user, LibraryBudgetProposal $proposal): bool
    {
        return $this->can($user, 'library.budget.approve') && $proposal->status === 'verified';
    }

    public function rejectBudget(User $user, LibraryBudgetProposal $proposal): bool
    {
        if (! in_array($proposal->status, ['pending', 'verified'], true)) {
            return false;
        }

        if ($proposal->status === 'pending') {
            return $this->can($user, 'library.budget.verify') || $this->can($user, 'library.budget.reject');
        }

        return $this->can($user, 'library.budget.approve') || $this->can($user, 'library.budget.reject');
    }

    public function viewBudgetTransactions(User $user): bool
    {
        return $this->can($user, 'library.budget.view');
    }

    // ------------------------------------------------------------------
    // Reports & access history
    // ------------------------------------------------------------------

    public function viewReports(User $user): bool
    {
        return $this->can($user, 'library.report.view');
    }

    public function exportReports(User $user): bool
    {
        return $this->can($user, 'library.report.export');
    }

    public function viewAccess(User $user): bool
    {
        return $this->can($user, 'library.access.view');
    }
}
