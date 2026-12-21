<?php

use App\Http\Controllers\Student\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:student', 'permission:student.access'])->prefix('student')->group(function () {
    Route::get('/', [StudentController::class, 'dashboard']);
    Route::get('/assignments', [StudentController::class, 'assignments']);
    Route::post('/assignments/{id}/submit', [StudentController::class, 'submit']);
    Route::get('/assignments/{id}/history', [StudentController::class, 'history']);
    Route::get('/grades', [StudentController::class, 'grades']);
    Route::get('/report', [StudentController::class, 'report']);
    Route::get('/report/print', [StudentController::class, 'reportPrint']);
    Route::get('/report/pdf', [StudentController::class, 'reportPdf']);
});



