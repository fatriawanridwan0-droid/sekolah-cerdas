<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use App\Support\OrgService;
use App\Services\StudentReports\StudentReportWorkflowService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('student-reports:expire-unanswered', function (StudentReportWorkflowService $workflow) {
    $reportIds = DB::table('student_reports')
        ->where('status', 'awaiting_response')
        ->whereNotNull('response_deadline_at')
        ->where('response_deadline_at', '<=', now())
        ->orderBy('id')
        ->limit(500)
        ->pluck('id');

    $expired = 0;
    foreach ($reportIds as $reportId) {
        $expired += $workflow->expireUnanswered((int) $reportId) ? 1 : 0;
    }

    $this->info("Reports marked unanswered: {$expired}");
})->purpose('Mark student reports unanswered after their response deadline');

Schedule::command('student-reports:expire-unanswered')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('organization:expire-substitutions', function () {
    $expired = OrgService::expireDueSubstitutions();
    $suspended = OrgService::expireDueSuspensions();
    $this->info("Organization substitutions completed: {$expired}; suspensions completed: {$suspended}");
})->purpose('Restore class officers after temporary substitutions and suspensions expire');

Schedule::command('organization:expire-substitutions')->everyMinute()->withoutOverlapping();

