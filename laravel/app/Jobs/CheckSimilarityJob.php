<?php

namespace App\Jobs;

use App\Support\JobRun;
use App\Support\Similarity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckSimilarityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int,int> backoff detik antar percobaan */
    public array $backoff = [10, 60, 300];

    public function __construct(public int $submissionId, public ?int $runId = null)
    {
    }

    public function handle(): void
    {
        if ($this->runId) {
            JobRun::markProcessing($this->runId);
        }
        try {
            Similarity::checkSubmission($this->submissionId);
            if ($this->runId) {
                JobRun::markSucceeded($this->runId, ['submission_id' => $this->submissionId]);
            }
        } catch (\Throwable $e) {
            if ($this->runId) {
                JobRun::markFailed($this->runId, $e);
            }
            throw $e; // biarkan sistem antrean retry sesuai $tries
        }
    }

    public static function dispatchUnique(int $submissionId, ?int $actorId = null): bool
    {
        $dedupe = 'similarity:' . $submissionId;
        $claim = JobRun::claim('similarity', $dedupe, ['submission_id' => $submissionId], null, $submissionId, $actorId);
        if (! $claim['created']) {
            return false; // sudah ada run aktif untuk pengumpulan ini
        }
        static::dispatch($submissionId, $claim['run_id']);
        return true;
    }
}
