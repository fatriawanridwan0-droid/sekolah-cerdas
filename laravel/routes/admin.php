<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AccountTypeController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ProfessionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RosterController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeachingAssignmentController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin', 'permission:admin.access'])->prefix('admin')->group(function () {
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

    // Kelola role & profesi: hanya Super Admin (system.* = super-only).
    Route::middleware('permission:system.roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index']);
        Route::post('/roles', [RoleController::class, 'store']);
        Route::get('/roles/{id}/edit', [RoleController::class, 'edit']);
        Route::post('/roles/{id}/edit', [RoleController::class, 'update']);
        Route::post('/roles/{id}/delete', [RoleController::class, 'destroy']);
    });
    Route::middleware('permission:system.professions.manage')->group(function () {
        Route::get('/professions', [ProfessionController::class, 'index']);
        Route::post('/professions', [ProfessionController::class, 'store']);
        Route::post('/professions/{id}/edit', [ProfessionController::class, 'update']);
        Route::post('/professions/{id}/delete', [ProfessionController::class, 'destroy']);
    });
    Route::middleware('permission:system.account_types.manage')->group(function () {
        Route::get('/account-types', [AccountTypeController::class, 'index']);
        Route::post('/account-types', [AccountTypeController::class, 'store']);
        Route::post('/account-types/{id}/edit', [AccountTypeController::class, 'update']);
        Route::post('/account-types/{id}/delete', [AccountTypeController::class, 'destroy']);
    });
});



