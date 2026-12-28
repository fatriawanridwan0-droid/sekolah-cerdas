<?php

use App\Http\Controllers\Teacher\CashApprovalController;
use App\Http\Controllers\Teacher\TeacherController;
use App\Http\Controllers\Organization\OrganizationController;
use App\Http\Controllers\Organization\DutyScheduleController;
use App\Http\Controllers\StudentReports\StudentReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:teacher', 'permission:teacher.access'])->prefix('teacher')->group(function () {
    Route::get('/', [TeacherController::class, 'dashboard']);
    Route::get('/attendance', [TeacherController::class, 'attendanceIndex'])->middleware('permission:attendance.view');
    Route::get('/attendance-approvals', [TeacherController::class, 'attendanceApprovals'])->middleware('permission:attendance.view');
    Route::get('/attendance-approvals/{sessionId}', [TeacherController::class, 'attendanceApprovalDetail'])->middleware('permission:attendance.view');
    Route::post('/attendance-approvals/{sessionId}/approve', [TeacherController::class, 'approveAttendance'])->middleware('permission:attendance.update');
    Route::post('/attendance-approvals/{sessionId}/reject', [TeacherController::class, 'rejectAttendance'])->middleware('permission:attendance.update');
    Route::get('/attendance-approvals/{sessionId}/print', [TeacherController::class, 'attendanceApprovalPrint'])->middleware('permission:attendance.view');
    Route::get('/attendance-approvals/{sessionId}/export', [TeacherController::class, 'attendanceApprovalExport'])->middleware('permission:attendance.view');
    Route::get('/attendance-approvals/{sessionId}/pdf', [TeacherController::class, 'attendanceApprovalPdf'])->middleware('permission:attendance.view');

    // Tanda tangan (TTD) guru: canvas / upload gambar, disimpan per pengguna
    Route::get('/signature', [TeacherController::class, 'signatureImage'])->middleware('permission:attendance.view');
    Route::post('/signature', [TeacherController::class, 'saveSignature'])->middleware('permission:attendance.update');
    Route::post('/attendance-approvals/{sessionId}/records/{recordId}/approve', [TeacherController::class, 'approveAttendanceRecord'])->middleware('permission:attendance.update');
    Route::post('/attendance-approvals/{sessionId}/records/{recordId}/reject', [TeacherController::class, 'rejectAttendanceRecord'])->middleware('permission:attendance.update');

    Route::get('/cash-approvals', [CashApprovalController::class, 'index'])->middleware('permission:teacher.access');
    Route::post('/cash-approvals/{id}/approve', [CashApprovalController::class, 'approve'])->middleware('permission:teacher.access');
    Route::post('/cash-approvals/{id}/reject', [CashApprovalController::class, 'reject'])->middleware('permission:teacher.access');

    Route::get('/attendance/{classId}', [TeacherController::class, 'attendance'])->middleware('permission:attendance.view');
    Route::post('/attendance/{classId}', [TeacherController::class, 'saveAttendance'])->middleware('permission:attendance.create,attendance.update');
    Route::post('/attendance/{classId}/delete', [TeacherController::class, 'destroyAttendance'])->middleware('permission:attendance.delete');

    Route::get('/assignments', [TeacherController::class, 'assignments'])->middleware('permission:assignments.view');
    Route::get('/assignments/create', [TeacherController::class, 'createAssignment'])->middleware('permission:assignments.create');
    Route::get('/assignments/import', [TeacherController::class, 'importAssignment'])->middleware('permission:assignments.create');
    Route::post('/assignments/import/preview', [TeacherController::class, 'previewImportAssignment'])->middleware('permission:assignments.create');
    Route::post('/assignments/import/bulk', [TeacherController::class, 'bulkImportAssignment'])->middleware('permission:assignments.create');
    Route::post('/assignments', [TeacherController::class, 'storeAssignment'])->middleware('permission:assignments.create');
    Route::get('/assignments/{id}', [TeacherController::class, 'showAssignment'])->middleware('permission:assignments.view');
    Route::get('/assignments/{id}/edit', [TeacherController::class, 'editAssignment'])->middleware('permission:assignments.update');
    Route::post('/assignments/{id}/update', [TeacherController::class, 'updateAssignment'])->middleware('permission:assignments.update');
    Route::get('/assignments/{id}/regrade', [TeacherController::class, 'regradeAssignment'])->middleware('permission:submissions.grade');
    Route::post('/assignments/{id}/regrade', [TeacherController::class, 'applyRegrade'])->middleware('permission:submissions.grade');
    Route::post('/assignments/{id}/delete', [TeacherController::class, 'destroyAssignment'])->middleware('permission:assignments.delete');

    Route::get('/gradebook', [TeacherController::class, 'gradebook'])->middleware('permission:grades.view');
    Route::post('/gradebook', [TeacherController::class, 'storeGrades'])->middleware('permission:grades.create,grades.update');

    Route::get('/submissions', [TeacherController::class, 'submissions'])->middleware('permission:submissions.grade');
    Route::get('/submissions/{id}/similarity', [TeacherController::class, 'submissionSimilarity'])->middleware('permission:submissions.grade');
    Route::post('/submissions/{id}/grade', [TeacherController::class, 'gradeSubmission'])->middleware('permission:submissions.grade');

    // Modul Organisasi & Tata Kelas (posisi per kelas, keanggotaan, periode)
    Route::get('/organization', [OrganizationController::class, 'index'])->middleware('permission:organization.view');
    Route::get('/organization/classes/{classId}', [OrganizationController::class, 'classDetail'])->middleware('permission:organization.view');
    Route::get('/organization/classes/{classId}/students/{studentId}/detail', [OrganizationController::class, 'studentDetail'])->middleware('permission:organization.view');
    Route::get('/organization/periods', [OrganizationController::class, 'periodsIndex'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/positions/{positionId}/toggle', [OrganizationController::class, 'togglePosition'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/positions/{positionId}', [OrganizationController::class, 'updatePosition'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/positions/{positionId}/assign', [OrganizationController::class, 'assignPosition'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/positions/{positionId}/revoke', [OrganizationController::class, 'revokePosition'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/positions/{positionId}/replace', [OrganizationController::class, 'replacePosition'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/positions/{positionId}/substitute', [OrganizationController::class, 'substitutePosition'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/suspensions/{suspensionId}/reactivate', [OrganizationController::class, 'reactivateSuspension'])->middleware('permission:organization.view');
    Route::post('/organization/classes/{classId}/collaborators', [OrganizationController::class, 'inviteCollaborator'])->middleware('permission:organization.view');
    Route::post('/organization/invitations/{invitationId}', [OrganizationController::class, 'respondToCollaboratorInvitation'])->middleware('permission:organization.view');
    Route::post('/organization/periods', [OrganizationController::class, 'periodStore'])->middleware('permission:organization.view');
    Route::post('/organization/periods/{id}/activate', [OrganizationController::class, 'periodActivate'])->middleware('permission:organization.view');
    Route::post('/organization/periods/{id}/end', [OrganizationController::class, 'periodEnd'])->middleware('permission:organization.view');

    // Modul Organisasi — pemilihan (Fase 5)
    Route::get('/organization/elections', [OrganizationController::class, 'electionsIndex'])->middleware('permission:organization.view');
    Route::post('/organization/elections', [OrganizationController::class, 'createElection'])->middleware('permission:organization.view');
    Route::post('/organization/elections/{id}/close', [OrganizationController::class, 'closeElection'])->middleware('permission:organization.view');
    Route::post('/organization/elections/{id}/cancel', [OrganizationController::class, 'cancelElection'])->middleware('permission:organization.view');
    Route::post('/organization/elections/{id}/approve', [OrganizationController::class, 'approve'])->middleware('permission:organization.view');

    Route::get('/duty-schedules', [DutyScheduleController::class, 'teacherIndex'])->middleware('permission:organization.view');
    Route::post('/duty-schedules', [DutyScheduleController::class, 'storeTeacher'])->middleware('permission:organization.view');
    Route::post('/duty-schedules/{id}/approve', [DutyScheduleController::class, 'approve'])->middleware('permission:organization.view');
    Route::post('/duty-schedules/{id}/reject', [DutyScheduleController::class, 'reject'])->middleware('permission:organization.view');

    // Fitur baru untuk Guru
    Route::get('/academic-year', [OrganizationController::class, 'academicYearIndex'])->middleware('permission:organization.view');
    Route::get('/class-promotion', [OrganizationController::class, 'classPromotionIndex'])->middleware('permission:organization.view');
    Route::get('/lesson-schedule', [OrganizationController::class, 'lessonScheduleIndex'])->middleware('permission:organization.view');

    Route::prefix('student-reports')->group(function () {
        Route::get('/', [StudentReportController::class, 'index']);
        Route::get('/{id}', [StudentReportController::class, 'show'])->whereNumber('id');
        Route::post('/{id}/messages', [StudentReportController::class, 'message'])->whereNumber('id');
        Route::post('/{id}/escalate', [StudentReportController::class, 'escalate'])->whereNumber('id');
        Route::post('/{id}/resolve', [StudentReportController::class, 'resolve'])->whereNumber('id');
    });
});
