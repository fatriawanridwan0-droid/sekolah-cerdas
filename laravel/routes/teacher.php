<?php

use App\Http\Controllers\Teacher\TeacherController;
use Illuminate\Support\Facades\Route;

// Area guru dijaga izin per fitur (permission:) menggantikan `role:teacher`.
// Role guru dan wali_kelas membawa izin teacher.*; role buatan sendiri dan hak khusus per pengguna
// hanya membuka fitur yang izinnya diberikan. Akun guru lama yang belum dipetakan mengikuti kolom
// users.role lewat PermissionService::legacyFallbackRoles, dan bila tabel RBAC belum dimigrasi
// Gate jatuh ke perilaku lama (lihat AppServiceProvider).
Route::middleware(['auth'])->prefix('teacher')->group(function () {
    Route::get('/', [TeacherController::class, 'dashboard'])->middleware('permission:teacher.dashboard.view');

    Route::middleware('permission:teacher.attendance.manage')->group(function () {
        Route::get('/attendance/{classId}', [TeacherController::class, 'attendance']);
        Route::post('/attendance/{classId}', [TeacherController::class, 'saveAttendance']);
        Route::post('/attendance/{classId}/delete', [TeacherController::class, 'destroyAttendance']);
    });

    Route::middleware('permission:teacher.assignments.manage')->group(function () {
        Route::get('/assignments', [TeacherController::class, 'assignments']);
        Route::post('/assignments', [TeacherController::class, 'storeAssignment']);
        Route::post('/assignments/{id}/delete', [TeacherController::class, 'destroyAssignment']);
    });

    Route::middleware('permission:teacher.gradebook.manage')->group(function () {
        Route::get('/gradebook', [TeacherController::class, 'gradebook']);
        Route::post('/gradebook', [TeacherController::class, 'storeGrades']);
    });

    Route::middleware('permission:teacher.submissions.grade')->group(function () {
        Route::get('/submissions', [TeacherController::class, 'submissions']);
        Route::post('/submissions/{id}/grade', [TeacherController::class, 'gradeSubmission']);
    });
});
