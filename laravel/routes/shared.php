<?php

use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Shared\FileController;
use App\Http\Controllers\Shared\GuideController;
use App\Http\Controllers\Shared\ImpersonationController;
use App\Http\Controllers\Shared\AccountProfileController;
use App\Http\Controllers\Shared\SchoolBrandController;
use App\Http\Controllers\Shared\AlpController;
use App\Http\Controllers\AlpRegistrationController;
use App\Http\Controllers\StudentReports\StudentReportController;
use Illuminate\Support\Facades\Route;

Route::get('/school-favicon', [SchoolBrandController::class, 'favicon'])->name('school.favicon');

Route::middleware('auth')->group(function () {
    Route::get('/school-logo', [SchoolBrandController::class, 'logo'])->name('school.logo');
    Route::get('/school-background', [SchoolBrandController::class, 'background'])->name('school.background');
    Route::get('/account/profile/details', [AccountProfileController::class, 'details'])->name('account.profile.details');
    Route::get('/account/avatar', [AccountProfileController::class, 'avatar'])->name('account.avatar');
    Route::get('/account/signature', [AccountProfileController::class, 'signature'])->name('account.signature');
    Route::post('/account/profile', [AccountProfileController::class, 'update'])->name('account.profile.update');
    Route::post('/account/view-level', [AccountProfileController::class, 'setViewLevel'])->name('account.view.level');

    Route::get('/account/change-password', [AccountController::class, 'show']);
    Route::post('/account/change-password', [AccountController::class, 'update']);

    Route::get('/files/{filename}', [FileController::class, 'show']);
    Route::get('/reports/attachments/{attachmentId}', [StudentReportController::class, 'attachment'])->whereNumber('attachmentId');
    Route::get('/guide/pdf', [GuideController::class, 'pdf']);
    Route::get('/guide/flowchart', [App\Http\Controllers\Shared\SystemFlowController::class, 'index'])->name('guide.flowchart');
    Route::get('/alp/{category}/{filename}', [AlpController::class, 'download'])->name('alp.download');

    Route::get('/alp-registration-requests', [AlpRegistrationController::class, 'index'])
        ->name('admin.alp-registration.requests')
        ->middleware('permission:alp.registration.siswa.approve,alp.registration.staff_guru.approve,alp.registration.admin.approve,alp.registration.orang_tua.approve');
    Route::post('/alp-registration-requests/{id}/approve', [AlpRegistrationController::class, 'approve'])
        ->name('admin.alp-registration.approve');
    Route::post('/alp-registration-requests/{id}/reject', [AlpRegistrationController::class, 'reject'])
        ->name('admin.alp-registration.reject');

    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop']);
    Route::post('/impersonate/{id}', [ImpersonationController::class, 'start'])->whereNumber('id');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});



