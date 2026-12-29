<?php

use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Shared\FileController;
use App\Http\Controllers\Shared\GuideController;
use App\Http\Controllers\Shared\ImpersonationController;
use App\Http\Controllers\Shared\AccountProfileController;
use App\Http\Controllers\Shared\SchoolBrandController;
use App\Http\Controllers\StudentReports\StudentReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/school-logo', [SchoolBrandController::class, 'logo'])->name('school.logo');
    Route::get('/account/profile/details', [AccountProfileController::class, 'details'])->name('account.profile.details');
    Route::get('/account/avatar', [AccountProfileController::class, 'avatar'])->name('account.avatar');
    Route::post('/account/profile', [AccountProfileController::class, 'update'])->name('account.profile.update');

    Route::get('/account/change-password', [AccountController::class, 'show']);
    Route::post('/account/change-password', [AccountController::class, 'update']);

    Route::get('/files/{filename}', [FileController::class, 'show']);
    Route::get('/reports/attachments/{attachmentId}', [StudentReportController::class, 'attachment'])->whereNumber('attachmentId');
    Route::get('/guide/pdf', [GuideController::class, 'pdf']);

    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop']);
    Route::post('/impersonate/{id}', [ImpersonationController::class, 'start'])->whereNumber('id');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});



