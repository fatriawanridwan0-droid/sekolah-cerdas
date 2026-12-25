<?php

use App\Http\Controllers\Teacher\TeacherController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:teacher', 'permission:teacher.access'])->prefix('teacher')->group(function () {
    Route::get('/', [TeacherController::class, 'dashboard']);
    Route::get('/attendance', [TeacherController::class, 'attendanceIndex'])->middleware('permission:attendance.view');

    Route::get('/attendance/{classId}', [TeacherController::class, 'attendance'])->middleware('permission:attendance.view');
    Route::post('/attendance/{classId}', [TeacherController::class, 'saveAttendance'])->middleware('permission:attendance.create,attendance.update');
    Route::post('/attendance/{classId}/delete', [TeacherController::class, 'destroyAttendance'])->middleware('permission:attendance.delete');

    Route::get('/assignments', [TeacherController::class, 'assignments'])->middleware('permission:assignments.view');
    Route::post('/assignments', [TeacherController::class, 'storeAssignment'])->middleware('permission:assignments.create');
    Route::post('/assignments/{id}/delete', [TeacherController::class, 'destroyAssignment'])->middleware('permission:assignments.delete');

    Route::get('/gradebook', [TeacherController::class, 'gradebook'])->middleware('permission:grades.view');
    Route::post('/gradebook', [TeacherController::class, 'storeGrades'])->middleware('permission:grades.create,grades.update');

    Route::get('/submissions', [TeacherController::class, 'submissions'])->middleware('permission:submissions.grade');
    Route::post('/submissions/{id}/grade', [TeacherController::class, 'gradeSubmission'])->middleware('permission:submissions.grade');
});
