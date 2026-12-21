<?php

use App\Http\Controllers\Teacher\TeacherController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:teacher', 'permission:teacher.access'])->prefix('teacher')->group(function () {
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



