<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StudentReport
{
    // Data rapor peserta didik: identitas, rekap absensi, rata-rata per mapel, riwayat tugas.
    public static function data(int $studentId): array
    {
        $student = DB::table('users as u')
            ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
            ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
            ->leftJoin('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->leftJoin('users as ht', 'ht.id', '=', 'c.homeroom_teacher_id')
            ->where('u.id', $studentId)->where('u.role', 'student')
            ->select('u.id', 'u.identifier', 'u.full_name', 'u.email', 'c.name as class_name',
                'l.code as level_code', 'ay.name as year_name', 'ht.full_name as homeroom_teacher')
            ->first();

        $attendance = DB::table('attendance_records as ar')
            ->join('attendance_sessions as s', 's.id', '=', 'ar.session_id')
            ->where('ar.student_id', $studentId)
            ->where(function($w){ $w->where('s.confirmation_status','confirmed')->orWhereNull('s.confirmation_status'); })
            ->where(function($w){ $w->where('ar.approval_status','confirmed')->orWhereNull('ar.approval_status'); })
            ->groupBy('ar.status')->select('ar.status', DB::raw('COUNT(*) as total'))->get();

        $rawScores = DB::table('grades as g')->join('subjects as s', 's.id', '=', 'g.subject_id')
            ->where('g.student_id', $studentId)
            ->select('s.name as subject_name', DB::raw('g.score/g.max_score*100 as percentage'))->get()
            ->concat(DB::table('assignment_submissions as sub')
                ->join('assignments as a', 'a.id', '=', 'sub.assignment_id')
                ->join('subjects as s', 's.id', '=', 'a.subject_id')
                ->where('sub.student_id', $studentId)->whereNotNull('sub.score')
                ->select('s.name as subject_name', DB::raw('sub.score/a.max_score*100 as percentage'))->get());
        $grouped = [];
        foreach ($rawScores as $row) {
            $grouped[$row->subject_name][] = (float) $row->percentage;
        }
        ksort($grouped);
        $grades = [];
        foreach ($grouped as $name => $values) {
            $grades[] = (object) [
                'subject_name' => $name,
                'average_score' => round(array_sum($values) / count($values), 1),
                'total_items' => count($values),
            ];
        }

        $submissions = DB::table('assignment_submissions as sub')
            ->join('assignments as a', 'a.id', '=', 'sub.assignment_id')
            ->join('subjects as s', 's.id', '=', 'a.subject_id')
            ->where('sub.student_id', $studentId)
            ->orderByDesc('sub.submitted_at')->limit(50)
            ->select('a.title', 's.name as subject_name', 'sub.submitted_at', 'sub.score', 'a.max_score', 'sub.feedback')
            ->get();

        return ['student' => $student, 'attendance' => $attendance, 'grades' => $grades, 'submissions' => $submissions];
    }
}
