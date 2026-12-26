<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Similarity
{
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/<[^>]+>/', ' ', $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $text = preg_replace('/\s+/u', ' ', trim($text));
        return $text;
    }

    public static function percent(string $a, string $b): float
    {
        $a = self::normalize($a);
        $b = self::normalize($b);
        if ($a === '' || $b === '') return 0.0;
        if ($a === $b) return 100.0;
        $tokensA = array_values(array_filter(explode(' ', $a), fn($t)=>mb_strlen($t) > 2));
        $tokensB = array_values(array_filter(explode(' ', $b), fn($t)=>mb_strlen($t) > 2));
        if (empty($tokensA) || empty($tokensB)) return 0.0;
        $setA = array_values(array_unique($tokensA));
        $setB = array_values(array_unique($tokensB));
        $inter = count(array_intersect($setA, $setB));
        $union = count(array_unique(array_merge($setA, $setB)));
        $jaccard = $union > 0 ? $inter / $union : 0.0;

        $ngramsA = self::ngrams($a, 5);
        $ngramsB = self::ngrams($b, 5);
        $interN = count(array_intersect($ngramsA, $ngramsB));
        $unionN = count(array_unique(array_merge($ngramsA, $ngramsB)));
        $ngramSim = $unionN > 0 ? $interN / $unionN : 0.0;

        $prefix = similar_text(mb_substr($a,0,2000), mb_substr($b,0,2000), $pct);
        $charSim = $pct / 100;

        $score = ($jaccard * 0.35) + ($ngramSim * 0.45) + ($charSim * 0.20);
        return round(min(100, $score * 100), 2);
    }

    private static function ngrams(string $text, int $n): array
    {
        $text = preg_replace('/\s+/', ' ', $text);
        $len = mb_strlen($text);
        if ($len <= $n) return $len > 0 ? [$text] : [];
        $out = [];
        for ($i=0; $i <= $len - $n; $i++) {
            $out[] = mb_substr($text, $i, $n);
        }
        return array_values(array_unique($out));
    }

    public static function submissionText(int $submissionId): string
    {
        $sub = DB::table('assignment_submissions')->where('id', $submissionId)->first();
        $parts = [];
        if ($sub && !empty($sub->answer_text)) $parts[] = $sub->answer_text;
        $answers = DB::table('assignment_submission_answers as sa')
            ->join('assignment_questions as q', 'q.id', '=', 'sa.question_id')
            ->leftJoin('assignment_question_options as o', 'o.id', '=', 'sa.option_id')
            ->where('sa.submission_id', $submissionId)
            ->select('q.type','q.prompt','sa.answer_text','o.option_text')
            ->get();
        foreach ($answers as $a) {
            if ($a->type === 'essay' && !empty($a->answer_text)) $parts[] = $a->answer_text;
            // MCQ tidak dibandingkan sebagai kemiripan teks
        }
        return trim(implode("\n", $parts));
    }

    public static function checkSubmission(int $submissionId): void
    {
        $submission = DB::table('assignment_submissions as sub')
            ->join('assignments as a','a.id','=','sub.assignment_id')
            ->where('sub.id', $submissionId)
            ->select('sub.*','a.teacher_id','a.title','a.subject_id','a.assignment_type')
            ->first();
        if (!$submission) return;
        $text = self::submissionText($submissionId);
        if (mb_strlen(self::normalize($text)) < 30) return; // terlalu pendek

        // bandingkan dengan submission lain pada tugas "sama" (judul+mapel+guru+tipe), lintas kelas
        $others = DB::table('assignment_submissions as sub')
            ->join('assignments as a','a.id','=','sub.assignment_id')
            ->where('a.teacher_id', $submission->teacher_id)
            ->where('a.title', $submission->title)
            ->where('a.subject_id', $submission->subject_id)
            ->where('sub.id', '!=', $submissionId)
            ->select('sub.id','sub.student_id','sub.submitted_at')
            ->orderBy('sub.submitted_at')
            ->limit(200)
            ->get();

        foreach ($others as $other) {
            $otherText = self::submissionText((int)$other->id);
            if (mb_strlen(self::normalize($otherText)) < 30) continue;
            $percent = self::percent($text, $otherText);
            $flagged = $percent > 75.0;
            $details = json_encode(['method'=>'token_ngram_char','threshold'=>75,'note'=>'Indikasi kemiripan, bukan bukti kecurangan.']);
            $exists = DB::table('assignment_similarity_checks')
                ->where('assignment_id', $submission->assignment_id)
                ->where('submission_id', $submissionId)
                ->where('compared_submission_id', $other->id)
                ->first();
            $payload = [
                'assignment_id'=>$submission->assignment_id,
                'submission_id'=>$submissionId,
                'compared_submission_id'=>$other->id,
                'student_id'=>$submission->student_id,
                'compared_student_id'=>$other->student_id,
                'similarity_percent'=>$percent,
                'is_flagged'=>$flagged ? 1 : 0,
                'details'=>$details,
                'updated_at'=>now(),
            ];
            if ($exists) DB::table('assignment_similarity_checks')->where('id',$exists->id)->update($payload);
            else { $payload['created_at']=now(); DB::table('assignment_similarity_checks')->insert($payload); }
        }
    }
}
