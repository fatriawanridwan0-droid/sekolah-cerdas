<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JobRun
{
    /**
     * Buat catatan run bila belum ada run aktif dengan dedupe_key sama.
     * @return array{run_id:int|null,created:bool}
     */
    public static function claim(string $jobType, string $dedupeKey, array $payload = [], ?int $assignmentId = null, ?int $submissionId = null, ?int $actorId = null): array
    {
        try {
            $existing = DB::table('assignment_job_runs')->where('dedupe_key', $dedupeKey)->first();
            if ($existing && in_array($existing->status, ['queued', 'processing'], true)) {
                return ['run_id' => (int) $existing->id, 'created' => false];
            }
            $now = now();
            if ($existing) {
                DB::table('assignment_job_runs')->where('id', $existing->id)->update([
                    'status' => 'queued', 'attempts' => 0, 'payload' => json_encode($payload),
                    'result' => null, 'error_message' => null,
                    'started_at' => null, 'finished_at' => null, 'updated_at' => $now,
                ]);
                return ['run_id' => (int) $existing->id, 'created' => true];
            }
            $id = DB::table('assignment_job_runs')->insertGetId([
                'job_type' => $jobType, 'assignment_id' => $assignmentId, 'submission_id' => $submissionId,
                'actor_id' => $actorId, 'dedupe_key' => $dedupeKey, 'status' => 'queued',
                'payload' => json_encode($payload), 'created_at' => $now, 'updated_at' => $now,
            ]);
            return ['run_id' => (int) $id, 'created' => true];
        } catch (\Throwable $e) {
            Log::warning('job_run_claim_failed', ['dedupe_key' => $dedupeKey, 'error' => $e->getMessage()]);
            return ['run_id' => null, 'created' => true];
        }
    }

    public static function markProcessing(int $runId): void
    {
        try {
            DB::table('assignment_job_runs')->where('id', $runId)->update([
                'status' => 'processing', 'started_at' => now(),
                'attempts' => DB::raw('attempts + 1'), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('job_run_processing_failed', ['run_id' => $runId, 'error' => $e->getMessage()]);
        }
    }

    public static function markSucceeded(int $runId, array $result = []): void
    {
        try {
            DB::table('assignment_job_runs')->where('id', $runId)->update([
                'status' => 'succeeded', 'result' => json_encode($result),
                'finished_at' => now(), 'error_message' => null, 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('job_run_success_failed', ['run_id' => $runId, 'error' => $e->getMessage()]);
        }
    }

    public static function markFailed(int $runId, \Throwable $e): void
    {
        try {
            DB::table('assignment_job_runs')->where('id', $runId)->update([
                'status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 2000),
                'finished_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $ex) {
            Log::warning('job_run_failed_mark_failed', ['run_id' => $runId, 'error' => $ex->getMessage()]);
        }
    }
}
