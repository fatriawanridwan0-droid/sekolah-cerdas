<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeachingAssignmentController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $role = auth()->user()->role;
    return redirect($role === 'admin' ? '/admin' : ($role === 'teacher' ? '/teacher' : '/student'));
})->middleware('auth');

Route::middleware('throttle:auth')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login']);
    });
    Route::get('/register', [AuthController::class, 'showRegister']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgot']);
    Route::post('/forgot-password', [AuthController::class, 'forgot']);
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset']);
    Route::post('/reset-password/{token}', [AuthController::class, 'reset']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/account/change-password', [AccountController::class, 'show']);
    Route::post('/account/change-password', [AccountController::class, 'update']);
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/export', [UserController::class, 'export']);
    Route::get('/users/{id}/edit', [UserController::class, 'edit']);
    Route::get('/users/{id}/report', [ReportController::class, 'student']);
    Route::get('/users/{id}/report/pdf', [ReportController::class, 'studentPdf']);
    Route::post('/users/{id}/edit', [UserController::class, 'update']);
    Route::post('/users/{id}/toggle', [UserController::class, 'toggle']);
    Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);

    Route::get('/roster', [RosterController::class, 'index']);
    Route::post('/roster', [RosterController::class, 'store']);
    Route::get('/roster/export', [RosterController::class, 'export']);

    Route::get('/classes', [SchoolClassController::class, 'index']);
    Route::post('/classes', [SchoolClassController::class, 'store']);
    Route::get('/classes/{id}/edit', [SchoolClassController::class, 'edit']);
    Route::post('/classes/{id}/edit', [SchoolClassController::class, 'update']);
    Route::post('/classes/{id}/delete', [SchoolClassController::class, 'destroy']);

    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::post('/subjects', [SubjectController::class, 'store']);
    Route::get('/subjects/{id}/edit', [SubjectController::class, 'edit']);
    Route::post('/subjects/{id}/edit', [SubjectController::class, 'update']);
    Route::post('/subjects/{id}/delete', [SubjectController::class, 'destroy']);

    Route::get('/teaching-assignments', [TeachingAssignmentController::class, 'index']);
    Route::post('/teaching-assignments', [TeachingAssignmentController::class, 'store']);

    Route::get('/academic-years', [AcademicYearController::class, 'index']);
    Route::post('/academic-years', [AcademicYearController::class, 'store']);
    Route::post('/academic-years/{id}/activate', [AcademicYearController::class, 'activate']);

    Route::get('/promotion', [PromotionController::class, 'index']);
    Route::post('/promotion', [PromotionController::class, 'promote']);
    Route::post('/promotion/rollover', [PromotionController::class, 'rollover']);

    Route::get('/timetable', [TimetableController::class, 'index']);
    Route::post('/timetable', [TimetableController::class, 'store']);

    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::post('/announcements', [AnnouncementController::class, 'store']);
    Route::get('/announcements/{id}/edit', [AnnouncementController::class, 'edit']);
    Route::post('/announcements/{id}/edit', [AnnouncementController::class, 'update']);
    Route::post('/announcements/{id}/delete', [AnnouncementController::class, 'destroy']);

    Route::get('/reports', [ReportController::class, 'index']);
});

Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->group(function () {
    Route::get('/', [TeacherController::class, 'dashboard']);
    Route::get('/attendance/{classId}', [TeacherController::class, 'attendance']);
    Route::post('/attendance/{classId}', [TeacherController::class, 'saveAttendance']);
    Route::post('/attendance/{classId}/delete', [TeacherController::class, 'destroyAttendance']);
    Route::get('/assignments', [TeacherController::class, 'assignments']);
    Route::post('/assignments', [TeacherController::class, 'storeAssignment']);
    Route::post('/assignments/{id}/delete', [TeacherController::class, 'destroyAssignment']);
    Route::get('/gradebook', [TeacherController::class, 'gradebook']);
    Route::post('/gradebook', [TeacherController::class, 'storeGrades']);
    Route::get('/submissions', [TeacherController::class, 'submissions']);
    Route::post('/submissions/{id}/grade', [TeacherController::class, 'gradeSubmission']);
});

Route::middleware(['auth', 'role:student'])->prefix('student')->group(function () {
    Route::get('/', [StudentController::class, 'dashboard']);
    Route::get('/assignments', [StudentController::class, 'assignments']);
    Route::post('/assignments/{id}/submit', [StudentController::class, 'submit']);
    Route::get('/assignments/{id}/history', [StudentController::class, 'history']);
    Route::get('/grades', [StudentController::class, 'grades']);
    Route::get('/report', [StudentController::class, 'report']);
    Route::get('/report/print', [StudentController::class, 'reportPrint']);
    Route::get('/report/pdf', [StudentController::class, 'reportPdf']);
});

Route::middleware('auth')->get('/files/{filename}', [FileController::class, 'show']);
Route::middleware('auth')->get('/guide/pdf', [GuideController::class, 'pdf']);
Route::middleware('auth')->group(function () {
    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop']);
    Route::post('/impersonate/{id}', [ImpersonationController::class, 'start'])->whereNumber('id');
});
