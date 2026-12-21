<?php

use App\Http\Controllers\Student\StudentController;
use Illuminate\Support\Facades\Route;

// Area siswa dijaga izin per fitur (permission:) menggantikan `role:student`.
// Role siswa membawa izin student.*; role buatan sendiri dan hak khusus per pengguna hanya membuka
// fitur yang izinnya diberikan. Akun siswa lama yang belum dipetakan mengikuti kolom users.role
// lewat PermissionService::legacyFallbackRoles, dan bila tabel RBAC belum dimigrasi Gate jatuh
// ke perilaku lama (lihat AppServiceProvider).
Route::middleware(['auth'])->prefix('student')->group(function () {
    Route::get('/', [StudentController::class, 'dashboard'])->middleware('permission:student.dashboard.view');

    Route::middleware('permission:student.assignments.submit')->group(function () {
        Route::get('/assignments', [StudentController::class, 'assignments']);
        Route::post('/assignments/{id}/submit', [StudentController::class, 'submit']);
        Route::get('/assignments/{id}/history', [StudentController::class, 'history']);
    });

    Route::get('/grades', [StudentController::class, 'grades'])->middleware('permission:student.grades.view');

    Route::middleware('permission:student.report.view')->group(function () {
        Route::get('/report', [StudentController::class, 'report']);
        Route::get('/report/print', [StudentController::class, 'reportPrint']);
        Route::get('/report/pdf', [StudentController::class, 'reportPdf']);
    });
});
