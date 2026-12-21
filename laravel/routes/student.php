<?php

use App\Http\Controllers\Student\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:student', 'permission:student.access'])->prefix('student')->group(function () {
    Route::get('/', [StudentController::class, 'dashboard']);

    Route::get('/assignments', [StudentController::class, 'assignments'])->middleware('permission:assignments.view');
    Route::post('/assignments/{id}/submit', [StudentController::class, 'submit'])->middleware('permission:assignments.submit');
    Route::get('/assignments/{id}/history', [StudentController::class, 'history'])->middleware('permission:assignments.view');

    Route::get('/grades', [StudentController::class, 'grades'])->middleware('permission:grades.view');

    Route::get('/report', [StudentController::class, 'report'])->middleware('permission:report_cards.view');
    Route::get('/report/print', [StudentController::class, 'reportPrint'])->middleware('permission:report_cards.view');
    Route::get('/report/pdf', [StudentController::class, 'reportPdf'])->middleware('permission:report_cards.export_pdf');
});
