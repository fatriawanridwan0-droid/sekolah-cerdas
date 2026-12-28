<?php

use App\Http\Controllers\LibraryAccessController;
use App\Http\Controllers\LibraryBooksController;
use App\Http\Controllers\LibraryBudgetController;
use App\Http\Controllers\LibraryDashboardController;
use App\Http\Controllers\LibraryFinesController;
use App\Http\Controllers\LibraryLoansController;
use App\Http\Controllers\LibraryReportsController;
use App\Http\Controllers\LibrarySettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Library Routes
|--------------------------------------------------------------------------
|
| Route modul Perpustakaan. Otorisasi ditegakkan di server melalui middleware
| permission (Gate -> PermissionService) dan policy LibraryPolicy.
|
*/

Route::middleware(['auth'])->prefix('library')->name('library.')->group(function () {

    // ============ DASHBOARD ============
    Route::get('/', [LibraryDashboardController::class, 'index'])
        ->middleware('permission:library.dashboard.view')
        ->name('dashboard');

    // ============ BUKU ============
    Route::get('books', [LibraryBooksController::class, 'index'])
        ->middleware('permission:library.books.view')
        ->name('books.index');
    Route::get('books/create', [LibraryBooksController::class, 'create'])
        ->middleware('permission:library.books.create')
        ->name('books.create');
    Route::post('books', [LibraryBooksController::class, 'store'])
        ->middleware('permission:library.books.create')
        ->name('books.store');

    // Status unggahan digital (background) — hanya pemilik unggahan / petugas buku.
    Route::get('books/uploads/{upload}/status', [LibraryBooksController::class, 'uploadStatus'])
        ->name('books.uploads.status');
    Route::post('books/uploads/{upload}/retry', [LibraryBooksController::class, 'retryUpload'])
        ->middleware('permission:library.books.create,library.books.edit')
        ->name('books.uploads.retry');
    Route::delete('books/uploads/{upload}', [LibraryBooksController::class, 'dismissUpload'])
        ->middleware('permission:library.books.create,library.books.edit')
        ->name('books.uploads.dismiss');

    Route::get('books/{book}', [LibraryBooksController::class, 'show'])
        ->middleware('permission:library.books.view')
        ->name('books.show');
    Route::get('books/{book}/edit', [LibraryBooksController::class, 'edit'])
        ->middleware('permission:library.books.edit')
        ->name('books.edit');
    Route::put('books/{book}', [LibraryBooksController::class, 'update'])
        ->middleware('permission:library.books.edit')
        ->name('books.update');
    Route::delete('books/{book}', [LibraryBooksController::class, 'destroy'])
        ->middleware('permission:library.books.delete')
        ->name('books.destroy');

    // ============ PEMINJAMAN ============
    Route::get('loans', [LibraryLoansController::class, 'index'])
        ->middleware('permission:library.loans.view')
        ->name('loans.index');
    Route::get('loans/create', [LibraryLoansController::class, 'create'])
        ->middleware('permission:library.loans.create')
        ->name('loans.create');
    Route::post('loans', [LibraryLoansController::class, 'store'])
        ->middleware('permission:library.loans.create')
        ->name('loans.store');
    Route::get('loans/{loan}', [LibraryLoansController::class, 'show'])
        ->middleware('permission:library.loans.view')
        ->name('loans.show');
    Route::post('loans/{loan}/return', [LibraryLoansController::class, 'processReturn'])
        ->middleware('permission:library.loans.return,library.loans.manage')
        ->name('loans.return');
    Route::get('loans/{loan}/read', [LibraryLoansController::class, 'readDigital'])
        ->middleware('permission:library.loans.view')
        ->name('loans.read');
    Route::get('loans/{loan}/download', [LibraryLoansController::class, 'downloadDigital'])
        ->middleware('permission:library.loans.view')
        ->name('loans.download');

    // ============ DENDA ============
    Route::get('fines', [LibraryFinesController::class, 'index'])
        ->middleware('permission:library.fines.view')
        ->name('fines.index');
    Route::get('fines/{fine}', [LibraryFinesController::class, 'show'])
        ->middleware('permission:library.fines.view')
        ->name('fines.show');
    Route::post('fines/{fine}/pay', [LibraryFinesController::class, 'pay'])
        ->middleware('permission:library.fines.pay')
        ->name('fines.pay');

    // ============ ANGGARAN ============
    Route::get('budget', [LibraryBudgetController::class, 'index'])
        ->middleware('permission:library.budget.view')
        ->name('budget.index');
    Route::get('budget/create', [LibraryBudgetController::class, 'create'])
        ->middleware('permission:library.budget.create')
        ->name('budget.create');
    Route::post('budget', [LibraryBudgetController::class, 'store'])
        ->middleware('permission:library.budget.create')
        ->name('budget.store');
    Route::get('budget/export', [LibraryBudgetController::class, 'export'])
        ->middleware('permission:library.budget.export')
        ->name('budget.export');
    Route::get('budget/{proposal}', [LibraryBudgetController::class, 'show'])
        ->middleware('permission:library.budget.view')
        ->name('budget.show');
    Route::put('budget/{proposal}', [LibraryBudgetController::class, 'update'])
        ->middleware('permission:library.budget.create')
        ->name('budget.update');
    Route::post('budget/{proposal}/verify', [LibraryBudgetController::class, 'verify'])
        ->middleware('permission:library.budget.verify')
        ->name('budget.verify');
    Route::post('budget/{proposal}/approve', [LibraryBudgetController::class, 'approve'])
        ->middleware('permission:library.budget.approve')
        ->name('budget.approve');
    Route::post('budget/{proposal}/reject', [LibraryBudgetController::class, 'reject'])
        ->middleware('permission:library.budget.reject,library.budget.verify,library.budget.approve')
        ->name('budget.reject');
    Route::post('budget/transactions/{transaction}/realize', [LibraryBudgetController::class, 'realize'])
        ->middleware('permission:library.budget.realize')
        ->name('budget.realize');

    // ============ LAPORAN ============
    Route::get('reports', [LibraryReportsController::class, 'index'])
        ->middleware('permission:library.report.view')
        ->name('reports.index');
    Route::get('reports/export-pdf', [LibraryReportsController::class, 'exportPdf'])
        ->middleware('permission:library.report.export')
        ->name('reports.exportPdf');
    Route::get('reports/export-excel', [LibraryReportsController::class, 'exportExcel'])
        ->middleware('permission:library.report.export')
        ->name('reports.exportExcel');

    // ============ AKSES ANGGOTA ============
    Route::get('access', [LibraryAccessController::class, 'index'])
        ->middleware('permission:library.access.view')
        ->name('access.index');
    Route::post('access/{user}', [LibraryAccessController::class, 'store'])
        ->middleware('permission:library.access.manage')
        ->name('access.store');

    // ============ PENGATURAN ============
    Route::get('settings', [LibrarySettingsController::class, 'index'])
        ->middleware('permission:library.settings.view')
        ->name('settings.index');
    Route::put('settings', [LibrarySettingsController::class, 'update'])
        ->middleware('permission:library.settings.edit')
        ->name('settings.update');
});
