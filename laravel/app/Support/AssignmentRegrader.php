<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssignmentRegrader
{
    /**
     * Inti regrade (dipakai controller sinkron & RegradeAssignmentJob).
     * Transaksional: kegagalan membatalkan seluruh perubahan agar data
     * jawaban/nilai siswa tidak rusak sebagian.
     *
     * @param  Collection  $mcqQuestions
     * @param  Collection  $essayQuestions
     * @param  array<int,int>  $keyByQuestion question_id => option_id
     * @return array{updatedMcq:int,updatedEssay:int,skippedReviewed:int}
     */
    public static function run(int $assignmentId, Collection $mcqQuestions, Collection $essayQuestions, array $keyByQuestion): array
    {
        $updatedMcq = 0;
        $updatedEssay = 0;
        $skippedReviewed = 0;

        DB::transaction(function () use ($assignmentId, $mcqQuestions, $essayQuestions, $keyByQuestion, &$updatedMcq, &$updatedEssay, &$skippedReviewed) {
            foreach ($keyByQuestion as $qid => $oid) {
                DB::table('assignment_question_options')->where('question_id', $qid)->update(['is_correct' => 0]);
                DB::table('assignment_question_options')->where('id', $oid)->where('question_id', $qid)->update(['is_correct' => 1]);
            }

            $hasRecCols = Schema::hasColumn('assignment_submission_answers', 'recommended_score');
            $submissions = DB::table('assignment_submissions')->where('assignment_id', $assignmentId)->get(['id', 'reviewed_at']);

            foreach ($submissions as $sub) {
                $reviewed = ! empty($sub->reviewed_at);
                foreach ($mcqQuestions as $q) {
                    $ans = DB::table('assignment_submission_answers')->where('submission_id', $sub->id)->where('question_id', $q->id)->first();
                    if (! $ans) {
                        continue;
                    }
                    $correct = $ans->option_id && DB::table('assignment_question_options')->where('id', $ans->option_id)->value('is_correct');
                    $payload = ['is_correct' => $correct ? 1 : 0, 'updated_at' => now()];
                    if (! $reviewed) {
                        $payload['score'] = $correct ? (float) $q->points : 0.0;
                        $payload['graded_source'] = 'auto_mcq';
                        $updatedMcq++;
                    } else {
                        $skippedReviewed++;
                        if ($hasRecCols) {
                            $payload['recommended_score'] = $correct ? (float) $q->points : 0.0;
                            $payload['recommendation_note'] = 'Hasil regrade PG berdasarkan kunci terbaru (pengumpulan sudah direview; skor akhir tidak diubah).';
                        }
                    }
                    DB::table('assignment_submission_answers')->where('id', $ans->id)->update($payload);
                }

                if ($hasRecCols) {
                    foreach ($essayQuestions as $q) {
                        $ans = DB::table('assignment_submission_answers')->where('submission_id', $sub->id)->where('question_id', $q->id)->first();
                        if (! $ans) {
                            continue;
                        }
                        $rec = EssayAdvisor::recommend((string) ($ans->answer_text ?? ''), $q->rubric ?? null, (float) $q->points);
                        DB::table('assignment_submission_answers')->where('id', $ans->id)->update([
                            'recommended_score' => $rec['score'],
                            'recommendation_note' => $rec['note'],
                            'graded_source' => $ans->graded_source ?: 'essay_recommended',
                            'updated_at' => now(),
                        ]);
                        $updatedEssay++;
                    }
                }
            }
        });

        return ['updatedMcq' => $updatedMcq, 'updatedEssay' => $updatedEssay, 'skippedReviewed' => $skippedReviewed];
    }
}
