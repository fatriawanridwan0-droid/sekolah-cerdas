<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ImpersonationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/account/change-password', [AccountController::class, 'show']);
    Route::post('/account/change-password', [AccountController::class, 'update']);

    Route::get('/files/{filename}', [FileController::class, 'show']);
    Route::get('/guide/pdf', [GuideController::class, 'pdf']);

    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop']);
    Route::post('/impersonate/{id}', [ImpersonationController::class, 'start'])->whereNumber('id');
});
