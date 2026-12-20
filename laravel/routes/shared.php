<?php

use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Shared\FileController;
use App\Http\Controllers\Shared\GuideController;
use App\Http\Controllers\Shared\ImpersonationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/account/change-password', [AccountController::class, 'show']);
    Route::post('/account/change-password', [AccountController::class, 'update']);

    Route::get('/files/{filename}', [FileController::class, 'show']);
    Route::get('/guide/pdf', [GuideController::class, 'pdf']);

    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop']);
    Route::post('/impersonate/{id}', [ImpersonationController::class, 'start'])->whereNumber('id');
});



