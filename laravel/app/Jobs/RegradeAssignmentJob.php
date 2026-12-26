<?php

namespace App\Jobs;

use App\Support\AssignmentRegrader;
use App\Support\Audit;
use App\Support\JobRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class RegradeAssignmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int,int> */
    public array $backoff = [10, 60, 300];

    /**
     * @param  array<int,int>  $keyByQuestion question_id => option_id
     */
    public function __construct(
        public int $assignmentId,
        public array $keyByQuestion = [],
        public ?int $actorId = null,
        public ?int $runId = null
    ) {
    }

    public function handle(): void
    {
        if ($this->runId) {
            JobRun::markProcessing($this->runId);
        }
        try {
            $questions = DB::table('assignment_questions')->where('assignment_id', $this->assignmentId)->orderBy('order_no')->get();
            $result = AssignmentRegrader::run(
                $this->assignmentId,
                $questions->where('type', 'mcq'),
                $questions->where('type', 'essay'),
                $this->keyByQuestion
            );
            if ($this->runId) {
                JobRun::markSucceeded($this->runId, $result + ['assignment_id' => $this->assignmentId]);
            }
            Audit::log(Request::capture(), 'teacher.assignment_regraded', 'assignment', $this->assignmentId, [
                'keys_updated' => count($this->keyByQuestion),
                'mcq_regraded' => $result['updatedMcq'],
                'essay_recommended' => $result['updatedEssay'],
                'skipped_reviewed_mcq' => $result['skippedReviewed'],
                'via' => 'queued_job',
            ], $this->actorId);
        } catch (\Throwable $e) {
            if ($this->runId) {
                JobRun::markFailed($this->runId, $e);
            }
            throw $e;
        }
    }

    public static function dispatchUnique(int $assignmentId, array $keyByQuestion = [], ?int $actorId = null): bool
    {
        $keyHash = substr(md5(json_encode($keyByQuestion)), 0, 10);
        $dedupe = 'regrade:' . $assignmentId . ':' . $keyHash;
        $claim = JobRun::claim('regrade', $dedupe, ['assignment_id' => $assignmentId, 'keys' => $keyByQuestion], $assignmentId, null, $actorId);
        if (! $claim['created']) {
            return false;
        }
        static::dispatch($assignmentId, $keyByQuestion, $actorId, $claim['run_id']);
        return true;
    }
}
