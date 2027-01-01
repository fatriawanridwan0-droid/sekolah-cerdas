<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AccountTypeController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ClassRoleController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ProfessionController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\QueueSettingsController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RosterController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SchoolOrganizationController;
use App\Http\Controllers\Admin\SchoolOrganizationOperationsController;
use App\Http\Controllers\Admin\SekolahController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeachingAssignmentController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Shared\AlpController;
use App\Http\Controllers\AlpRegistrationController;
use App\Http\Controllers\Organization\OrganizationController;
use App\Http\Controllers\StudentReports\StudentReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin', 'permission:admin.access'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard']);
    Route::get('/alp-downloads', [AlpController::class, 'index'])->name('admin.alp-downloads');
    Route::get('/alp-downloads/assessment/{form}', [AlpController::class, 'assessmentForm'])->name('admin.alp-assessment.form');
    Route::post('/alp-downloads/files/{id}', [AlpController::class, 'updateFile'])->name('admin.alp-files.update');
    Route::delete('/alp-downloads/files/{id}', [AlpController::class, 'destroyFile'])->name('admin.alp-files.destroy');
    Route::post('/alp-downloads/{category}/upload', [AlpController::class, 'upload'])->name('admin.alp-files.upload');
    Route::post('/alp-downloads/token/generate', [AlpController::class, 'generateToken'])->name('admin.alp-files.token.generate');
    Route::post('/alp-downloads/pull', [AlpController::class, 'pull'])->name('admin.alp-files.pull');
    Route::get('/alp-registration-requests', [AlpRegistrationController::class, 'index'])
        ->name('admin.alp-registration.requests.legacy')
        ->middleware('permission:alp.registration.siswa.approve,alp.registration.staff_guru.approve,alp.registration.admin.approve,alp.registration.orang_tua.approve');
    Route::post('/alp-registration-requests/{id}/approve', [AlpRegistrationController::class, 'approve'])
        ->name('admin.alp-registration.approve.legacy');
    Route::post('/alp-registration-requests/{id}/reject', [AlpRegistrationController::class, 'reject'])
        ->name('admin.alp-registration.reject.legacy');

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/export', [UserController::class, 'export']);
    Route::get('/families/lookup', [FamilyController::class, 'lookup'])->middleware('permission:users.view,users.update');
    Route::post('/families/{id}', [FamilyController::class, 'update'])->middleware('permission:users.update');
    Route::get('/users/{id}/detail', [UserController::class, 'show'])->name('admin.users.detail');
    Route::get('/users/{id}/edit', [UserController::class, 'edit']);
    Route::get('/users/{id}/report', [ReportController::class, 'student']);
    Route::get('/users/{id}/report/pdf', [ReportController::class, 'studentPdf']);
    Route::post('/users/{id}/edit', [UserController::class, 'update']);
    Route::post('/users/{id}/toggle', [UserController::class, 'toggle']);
    Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);

    Route::get('/roster', [RosterController::class, 'index']);
    Route::post('/roster', [RosterController::class, 'store']);
    Route::get('/roster/export', [RosterController::class, 'export']);
    Route::get('/roster/{id}/edit', [RosterController::class, 'edit'])->name('admin.roster.edit');
    Route::post('/roster/{id}', [RosterController::class, 'update'])->name('admin.roster.update');

    Route::get('/classes', [SchoolClassController::class, 'index']);
    Route::get('/classes/teacher-search', [SchoolClassController::class, 'teacherSearch']);
    Route::get('/classes/print', [SchoolClassController::class, 'printClasses']);
    Route::get('/classes/export', [SchoolClassController::class, 'exportClasses']);
    Route::post('/classes', [SchoolClassController::class, 'store']);
    Route::get('/classes/{id}/edit', [SchoolClassController::class, 'edit']);
    Route::post('/classes/{id}/edit', [SchoolClassController::class, 'update']);
    Route::post('/classes/{id}/delete', [SchoolClassController::class, 'destroy']);

    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::post('/subjects', [SubjectController::class, 'store']);
    Route::get('/subjects/{id}/edit', [SubjectController::class, 'edit']);
    Route::post('/subjects/{id}/edit', [SubjectController::class, 'update']);
    Route::post('/subjects/{id}/delete', [SubjectController::class, 'destroy']);

    Route::get('/teaching-assignments', [TeachingAssignmentController::class, 'index']);
    Route::post('/teaching-assignments', [TeachingAssignmentController::class, 'store']);

    Route::get('/academic-years', [AcademicYearController::class, 'index']);
    Route::post('/academic-years', [AcademicYearController::class, 'store']);
    Route::post('/academic-years/{id}/activate', [AcademicYearController::class, 'activate']);

    Route::get('/promotion', [PromotionController::class, 'index']);
    Route::post('/promotion', [PromotionController::class, 'promote']);
    Route::post('/promotion/rollover', [PromotionController::class, 'rollover']);

    Route::get('/timetable', [TimetableController::class, 'index']);
    Route::post('/timetable', [TimetableController::class, 'store']);

    Route::get('/school-organizations', [SchoolOrganizationController::class, 'index']);
    Route::post('/school-organizations', [SchoolOrganizationController::class, 'store']);
    Route::get('/school-organizations/{id}/documents/{documentId}', [SchoolOrganizationController::class, 'downloadDocument'])->name('admin.school-organizations.documents.show');
    Route::post('/school-organizations/{id}/toggle', [SchoolOrganizationController::class, 'toggle']);
    Route::post('/school-organizations/enrollments/{id}', [SchoolOrganizationController::class, 'reviewEnrollment']);
    Route::get('/school-organizations/roster', [SchoolOrganizationController::class, 'roster']);
    Route::get('/school-organizations/operations', [SchoolOrganizationOperationsController::class, 'index'])->name('admin.school-organizations.operations');
    Route::post('/school-organizations/operations/programs', [SchoolOrganizationOperationsController::class, 'storeProgram']);
    Route::post('/school-organizations/operations/programs/{id}', [SchoolOrganizationOperationsController::class, 'updateProgram']);
    Route::post('/school-organizations/operations/program-tasks', [SchoolOrganizationOperationsController::class, 'storeProgramTask']);
    Route::post('/school-organizations/operations/meetings', [SchoolOrganizationOperationsController::class, 'storeMeeting']);
    Route::post('/school-organizations/operations/meetings/{id}', [SchoolOrganizationOperationsController::class, 'updateMeeting']);
    Route::post('/school-organizations/operations/finance', [SchoolOrganizationOperationsController::class, 'storeFinance']);
    Route::post('/school-organizations/operations/finance/{id}/approve', [SchoolOrganizationOperationsController::class, 'approveFinance']);

    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::post('/announcements', [AnnouncementController::class, 'store']);

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs');
    Route::get('/audit-logs/{id}', [AuditLogController::class, 'show'])->name('admin.audit-logs.show');

    Route::get('/class-roles', [ClassRoleController::class, 'index'])->name('admin.class-roles');
    Route::post('/class-roles', [ClassRoleController::class, 'store'])->name('admin.class-roles.store');
    Route::post('/class-roles/{id}/delete', [ClassRoleController::class, 'destroy'])->name('admin.class-roles.destroy');
    Route::get('/announcements/{id}/edit', [AnnouncementController::class, 'edit']);
    Route::post('/announcements/{id}/edit', [AnnouncementController::class, 'update']);
    Route::post('/announcements/{id}/delete', [AnnouncementController::class, 'destroy']);

    Route::get('/reports', [ReportController::class, 'index']);

    // Kelola role & profesi: hanya Super Admin (system.* = super-only).
    Route::middleware('permission:system.roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index']);
        Route::post('/roles', [RoleController::class, 'store']);
        Route::get('/roles/{id}/edit', [RoleController::class, 'edit']);
        Route::post('/roles/{id}/edit', [RoleController::class, 'update']);
        Route::post('/roles/{id}/delete', [RoleController::class, 'destroy']);
    });
    Route::middleware('permission:system.professions.manage')->group(function () {
        Route::get('/professions', [ProfessionController::class, 'index']);
        Route::post('/professions', [ProfessionController::class, 'store']);
        Route::post('/professions/{id}/edit', [ProfessionController::class, 'update']);
        Route::post('/professions/{id}/delete', [ProfessionController::class, 'destroy']);
        Route::post('/professions/{id}/number', [ProfessionController::class, 'adjustNumber']);
    });
    Route::middleware('permission:system.account_types.manage')->group(function () {
        Route::get('/account-types', [AccountTypeController::class, 'index']);
        Route::post('/account-types', [AccountTypeController::class, 'store']);
        Route::post('/account-types/{id}/edit', [AccountTypeController::class, 'update']);
        Route::post('/account-types/{id}/delete', [AccountTypeController::class, 'destroy']);
    });

    // Modul Pengaturan Sekolah: khusus Super Admin (system.schools.manage)
    Route::middleware('permission:system.schools.manage')->group(function () {
        Route::get('/sekolah', [SekolahController::class, 'index'])->name('admin.sekolah');
        Route::get('/sekolah/create', [SekolahController::class, 'create'])->name('admin.sekolah.create');
        Route::post('/sekolah', [SekolahController::class, 'store'])->name('admin.sekolah.store');
        Route::get('/sekolah/{id}/edit', [SekolahController::class, 'edit'])->name('admin.sekolah.edit');
        Route::put('/sekolah/{id}', [SekolahController::class, 'update'])->name('admin.sekolah.update');
        Route::delete('/sekolah/{id}', [SekolahController::class, 'destroy'])->name('admin.sekolah.destroy');
        Route::get('/sekolah/media', [SekolahController::class, 'media'])->name('admin.sekolah.media');
        Route::post('/sekolah/{id}/level-contents', [SekolahController::class, 'storeLevelContent'])->name('admin.sekolah.level-contents.store');
        Route::post('/sekolah/level-contents/{id}/toggle', [SekolahController::class, 'toggleLevelContent'])->name('admin.sekolah.level-contents.toggle');
        Route::delete('/sekolah/level-contents/{id}', [SekolahController::class, 'destroyLevelContent'])->name('admin.sekolah.level-contents.destroy');
    });

    // Pengaturan Antrean & OCR: khusus Super Admin (dicek di controller, menu hanya tampil untuk Super Admin)
    Route::get('/queue-settings', [QueueSettingsController::class, 'index']);
    Route::post('/queue-settings', [QueueSettingsController::class, 'update']);
    Route::post('/queue-settings/runs/{id}/retry', [QueueSettingsController::class, 'retry']);

    Route::middleware('permission:organization.report.view_sensitive')->prefix('student-reports')->group(function () {
        Route::get('/', [StudentReportController::class, 'index']);
        Route::get('/{id}', [StudentReportController::class, 'show'])->whereNumber('id');
        Route::post('/{id}/messages', [StudentReportController::class, 'message'])->whereNumber('id');
        Route::post('/{id}/escalate', [StudentReportController::class, 'escalate'])->whereNumber('id');
        Route::post('/{id}/resolve', [StudentReportController::class, 'resolve'])->whereNumber('id');
    });
    Route::get('/student-reports/settings', [StudentReportController::class, 'settings']);
    Route::post('/student-reports/settings', [StudentReportController::class, 'updateSettings']);

    // [LEGACY/DUPLIKAT] Modul Data User - kanonik: /admin/users (Keputusan Fase 0/1)

    // [LEGACY/DUPLIKAT] Modul Data Kelas - kanonik: /admin/classes (Keputusan Fase 0/1)

    // [LEGACY/DUPLIKAT ISTILAH] Modul Roll - kanonik istilah: Role (/admin/roles) (Keputusan Fase 0/1)
    Route::middleware('permission:system.roles.manage')->group(function () {
    });

    // Modul Group (Lapis 2/3 - akses & visibilitas menu): admin_sekolah + Super Admin
    Route::middleware('permission:group.view,group.manage')->group(function () {
        Route::get('/group', [GroupController::class, 'index'])->name('admin.group');
        Route::get('/group/create', [GroupController::class, 'create'])->name('admin.group.create');
        Route::post('/group', [GroupController::class, 'store'])->name('admin.group.store');
        Route::get('/group/{id}/edit', [GroupController::class, 'edit'])->name('admin.group.edit');
        Route::put('/group/{id}', [GroupController::class, 'update'])->name('admin.group.update');
    });
    Route::middleware('permission:group.members.manage')->group(function () {
        Route::get('/group/{id}/users', [GroupController::class, 'users'])->name('admin.group.users');
        Route::post('/group/{id}/users', [GroupController::class, 'syncUsers'])->name('admin.group.users.sync');
        Route::post('/group/users/{id}/level-access', [GroupController::class, 'syncLevelAccess'])->name('admin.group.user.level-access.sync');
        Route::get('/group/users/{id}/menus', [GroupController::class, 'userMenus'])->name('admin.group.user.menus');
        Route::post('/group/users/{id}/menus', [GroupController::class, 'syncUserMenus'])->name('admin.group.user.menus.sync');
        Route::post('/group/menu-users/{menuId}', [GroupController::class, 'syncMenuUsers'])->name('admin.group.menu.users.sync');
        Route::get('/group/menu-users/{menuId}/search', [GroupController::class, 'searchMenuUsers'])->name('admin.group.menu.users.search');
        Route::post('/group/menu-users/{menuId}/revoke', [GroupController::class, 'revokeMenuUsers'])->name('admin.group.menu.users.revoke');
        Route::delete('/group/{id}', [GroupController::class, 'destroy'])->name('admin.group.destroy');
    });
    Route::middleware('permission:menu.view,menu.manage')->group(function () {
        Route::get('/menu', [MenuController::class, 'index'])->name('admin.menu');
        Route::get('/menu/create', [MenuController::class, 'create'])->name('admin.menu.create');
        Route::post('/menu', [MenuController::class, 'store'])->name('admin.menu.store');
        Route::get('/menu/{id}/edit', [MenuController::class, 'edit'])->name('admin.menu.edit');
        Route::put('/menu/{id}', [MenuController::class, 'update'])->name('admin.menu.update');
        Route::get('/menu/{id}/menus', [GroupController::class, 'menus'])->name('admin.group.menus');
        Route::post('/menu/{id}/menus', [GroupController::class, 'syncMenus'])->name('admin.group.menus.sync');
        Route::delete('/menu/{id}', [MenuController::class, 'destroy'])->name('admin.menu.destroy');
    });

    // Modul Organisasi & Tata Kelas (posisi per kelas, keanggotaan, periode)
    Route::get('/organization', [OrganizationController::class, 'index'])->middleware('permission:organization.view');
    Route::get('/organization/classes/{classId}', [OrganizationController::class, 'classDetail'])->middleware('permission:organization.view');
    Route::get('/organization/classes/{classId}/students/{studentId}/detail', [OrganizationController::class, 'studentDetail'])->middleware('permission:organization.view');
    Route::get('/organization/periods', [OrganizationController::class, 'periodsIndex'])->middleware('permission:organization.view');
    Route::post('/organization/positions/level-toggle', [OrganizationController::class, 'togglePositionLevel'])->middleware('permission:organization.view');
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

    // Modul Organisasi — laporan (Fase 6)
    Route::get('/organization/report/{classId}', [OrganizationController::class, 'report'])->middleware('permission:organization.view');

    // Modul Organisasi — sekretaris (Fase 8)
    Route::get('/organization/sekretaris', [OrganizationController::class, 'sekretarisIndex'])->middleware('permission:organization.view');
    Route::post('/organization/sekretaris/{classId}/assign', [OrganizationController::class, 'assignSekretaris'])->middleware('permission:organization.view');
    Route::post('/organization/sekretaris/{classId}/revoke', [OrganizationController::class, 'revokeSekretaris'])->middleware('permission:organization.view');

    // Modul Kas & Pengeluaran (Fase 9)
    Route::get('/cash/expenditures', [\App\Http\Controllers\Student\CashController::class, 'expendituresIndex'])->middleware('permission:cash.expenditures.view');
    Route::post('/cash/expenditures', [\App\Http\Controllers\Student\CashController::class, 'storeExpenditure'])->middleware('permission:cash.expenditures.create');
    Route::post('/cash/expenditures/{id}/approve', [\App\Http\Controllers\Student\CashController::class, 'approveExpenditure'])->middleware('permission:cash.expenditures.approve');
    Route::post('/cash/expenditures/{id}/reject', [\App\Http\Controllers\Student\CashController::class, 'rejectExpenditure'])->middleware('permission:cash.expenditures.reject');

    // Modul Organisasi — pemilihan (Fase 5)
    Route::get('/organization/elections', [OrganizationController::class, 'electionsIndex'])->middleware('permission:organization.view');
    Route::post('/organization/elections', [OrganizationController::class, 'createElection'])->middleware('permission:organization.view');
    Route::post('/organization/elections/{id}/close', [OrganizationController::class, 'closeElection'])->middleware('permission:organization.view');
    Route::post('/organization/elections/{id}/cancel', [OrganizationController::class, 'cancelElection'])->middleware('permission:organization.view');
    Route::post('/organization/elections/{id}/approve', [OrganizationController::class, 'approve'])->middleware('permission:organization.view');

});




