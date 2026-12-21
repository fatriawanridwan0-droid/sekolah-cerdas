<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ProfessionController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RosterController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeachingAssignmentController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Area admin kini dijaga izin per modul (permission:) menggantikan `role:admin`.
// super_admin dan admin_sekolah lolos semua modul; role buatan sendiri dan hak khusus per pengguna
// hanya membuka modul yang izinnya diberikan. Akun admin lama yang belum dipetakan diperlakukan
// sebagai admin_sekolah (lihat PermissionService::legacyFallbackRoles).
Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->middleware('permission:admin.dashboard.view');

    Route::middleware('permission:admin.users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/export', [UserController::class, 'export']);
        Route::get('/users/{id}/edit', [UserController::class, 'edit']);
    });
    Route::middleware('permission:admin.users.manage')->group(function () {
        Route::post('/users', [UserController::class, 'store']);
        Route::post('/users/{id}/edit', [UserController::class, 'update']);
        Route::post('/users/{id}/toggle', [UserController::class, 'toggle']);
        Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
    });
    Route::middleware('permission:admin.reports.view')->group(function () {
        Route::get('/users/{id}/report', [ReportController::class, 'student']);
        Route::get('/users/{id}/report/pdf', [ReportController::class, 'studentPdf']);
        Route::get('/reports', [ReportController::class, 'index']);
    });

    // Profesi, role, dan hak khusus per pengguna.
    Route::middleware('permission:admin.users.access.manage')->group(function () {
        Route::get('/users/{id}/access', [UserAccessController::class, 'show']);
        Route::post('/users/{id}/access/professions', [UserAccessController::class, 'addProfession']);
        Route::post('/users/{id}/access/professions/{rowId}/end', [UserAccessController::class, 'endProfession']);
        Route::post('/users/{id}/access/roles', [UserAccessController::class, 'assignRole']);
        Route::post('/users/{id}/access/roles/{rowId}/revoke', [UserAccessController::class, 'revokeRole']);
        Route::post('/users/{id}/access/permissions', [UserAccessController::class, 'grantPermission']);
        Route::post('/users/{id}/access/permissions/{rowId}/revoke', [UserAccessController::class, 'revokePermission']);
    });
    Route::middleware('permission:admin.professions.manage')->group(function () {
        Route::get('/professions', [ProfessionController::class, 'index']);
        Route::post('/professions', [ProfessionController::class, 'store']);
        Route::get('/professions/{id}/edit', [ProfessionController::class, 'edit']);
        Route::post('/professions/{id}/edit', [ProfessionController::class, 'update']);
        Route::post('/professions/{id}/delete', [ProfessionController::class, 'destroy']);
    });
    Route::middleware('permission:system.roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index']);
        Route::post('/roles', [RoleController::class, 'store']);
        Route::get('/roles/{id}/edit', [RoleController::class, 'edit']);
        Route::post('/roles/{id}/edit', [RoleController::class, 'update']);
        Route::post('/roles/{id}/delete', [RoleController::class, 'destroy']);
    });

    Route::middleware('permission:admin.roster.manage')->group(function () {
        Route::get('/roster', [RosterController::class, 'index']);
        Route::post('/roster', [RosterController::class, 'store']);
        Route::get('/roster/export', [RosterController::class, 'export']);
    });

    Route::middleware('permission:admin.classes.manage')->group(function () {
        Route::get('/classes', [SchoolClassController::class, 'index']);
        Route::post('/classes', [SchoolClassController::class, 'store']);
        Route::get('/classes/{id}/edit', [SchoolClassController::class, 'edit']);
        Route::post('/classes/{id}/edit', [SchoolClassController::class, 'update']);
        Route::post('/classes/{id}/delete', [SchoolClassController::class, 'destroy']);
    });

    Route::middleware('permission:admin.subjects.manage')->group(function () {
        Route::get('/subjects', [SubjectController::class, 'index']);
        Route::post('/subjects', [SubjectController::class, 'store']);
        Route::get('/subjects/{id}/edit', [SubjectController::class, 'edit']);
        Route::post('/subjects/{id}/edit', [SubjectController::class, 'update']);
        Route::post('/subjects/{id}/delete', [SubjectController::class, 'destroy']);
    });

    Route::middleware('permission:admin.teaching_assignments.manage')->group(function () {
        Route::get('/teaching-assignments', [TeachingAssignmentController::class, 'index']);
        Route::post('/teaching-assignments', [TeachingAssignmentController::class, 'store']);
    });

    Route::middleware('permission:admin.academic_years.manage')->group(function () {
        Route::get('/academic-years', [AcademicYearController::class, 'index']);
        Route::post('/academic-years', [AcademicYearController::class, 'store']);
        Route::post('/academic-years/{id}/activate', [AcademicYearController::class, 'activate']);
    });

    Route::middleware('permission:admin.promotion.manage')->group(function () {
        Route::get('/promotion', [PromotionController::class, 'index']);
        Route::post('/promotion', [PromotionController::class, 'promote']);
        Route::post('/promotion/rollover', [PromotionController::class, 'rollover']);
    });

    Route::middleware('permission:admin.timetable.manage')->group(function () {
        Route::get('/timetable', [TimetableController::class, 'index']);
        Route::post('/timetable', [TimetableController::class, 'store']);
    });

    Route::middleware('permission:admin.announcements.manage')->group(function () {
        Route::get('/announcements', [AnnouncementController::class, 'index']);
        Route::post('/announcements', [AnnouncementController::class, 'store']);
        Route::get('/announcements/{id}/edit', [AnnouncementController::class, 'edit']);
        Route::post('/announcements/{id}/edit', [AnnouncementController::class, 'update']);
        Route::post('/announcements/{id}/delete', [AnnouncementController::class, 'destroy']);
    });
});
