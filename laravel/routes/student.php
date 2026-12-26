<?php

use App\Http\Controllers\Student\CashController;
use App\Http\Controllers\Student\OrganizationController;
use App\Http\Controllers\Student\StudentController;
use App\Http\Controllers\Organization\DutyScheduleController;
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

    Route::get('/class-attendance', [StudentController::class, 'classAttendance'])->name('student.class-attendance');
    Route::post('/class-attendance', [StudentController::class, 'submitClassAttendance'])->name('student.class-attendance.submit');

    Route::get('/cash', [CashController::class, 'index'])->name('student.cash');
    Route::get('/cash/export', [CashController::class, 'export'])->name('student.cash.export');
    Route::post('/cash/plans', [CashController::class, 'storePlan'])->name('student.cash.plans.store');
    Route::post('/cash/charges/{chargeId}/paid', [CashController::class, 'markPaid'])->name('student.cash.charges.paid');
    Route::post('/cash/charges/{chargeId}/unpaid', [CashController::class, 'markUnpaid'])->name('student.cash.charges.unpaid');

    // Modul Organisasi (pencalonan + voting rahasia)
    Route::get('/organization', [OrganizationController::class, 'index'])->middleware('permission:organization.view');
    Route::post('/organization/nominations', [OrganizationController::class, 'storeNomination'])->middleware('permission:organization.nomination.submit');
    Route::post('/organization/elections/{electionId}/vote', [OrganizationController::class, 'vote'])->middleware('permission:organization.poll.vote');
    Route::post('/organization/enrollments', [OrganizationController::class, 'requestSchoolOrganization'])->middleware('permission:organization.view');

    Route::get('/duty-schedule', [DutyScheduleController::class, 'studentIndex']);
    Route::post('/duty-schedule', [DutyScheduleController::class, 'storeStudent']);
});
