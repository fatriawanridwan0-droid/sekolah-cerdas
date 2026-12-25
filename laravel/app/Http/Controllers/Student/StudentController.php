<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;

use App\Services\StudentReport;
use App\Support\Audit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $class = $user->class_id
            ? DB::table('classes as c')
                ->join('levels as l', 'l.id', '=', 'c.level_id')
                ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
                ->where('c.id', $user->class_id)
                ->select('c.name', 'l.code as level_code', 'ay.name as year_name')
                ->first()
            : null;

        $summary = [
            'attendance_month' => DB::table('attendance_records as ar')
                ->join('attendance_sessions as s', 's.id', '=', 'ar.session_id')
                ->where('ar.student_id', $user->id)
                ->where('s.attendance_date', '>=', now()->startOfMonth()->toDateString())
                ->count(),
            'pending_assignments' => DB::table('assignments as a')
                ->where('a.class_id', $user->class_id)
                ->where('a.is_published', 1)
                ->where('a.due_at', '>=', now())
                ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('assignment_submissions as sub')
                    ->whereColumn('sub.assignment_id', 'a.id')->where('sub.student_id', $user->id))
                ->count(),
        ];

        return view('student.dashboard', compact('class', 'summary'));
    }

    public function assignments(Request $request)
    {
        $user = $request->user();
        $assignments = DB::table('assignments as a')
            ->join('subjects as s', 's.id', '=', 'a.subject_id')
            ->join('users as u', 'u.id', '=', 'a.teacher_id')
            ->leftJoin('assignment_submissions as sub', function ($join) use ($user) {
                $join->on('sub.assignment_id', '=', 'a.id')->where('sub.student_id', '=', $user->id);
            })
            ->where('a.class_id', $user->class_id)->where('a.is_published', 1)
            ->select('a.*', 's.name as subject_name', 'u.full_name as teacher_name', 'sub.id as submission_id',
                'sub.submitted_at', 'sub.score', 'sub.feedback', 'sub.stored_file_name')
            ->selectRaw('(SELECT COUNT(*) FROM assignment_submission_versions v WHERE v.assignment_id=a.id AND v.student_id=?) AS version_count', [$user->id])
            ->orderBy('a.due_at')->get();

        return view('student.assignments', compact('assignments'));
    }

    public function submit(Request $request, $id)
    {
        $user = $request->user();
        $assignment = DB::table('assignments')->where('id', (int) $id)->where('class_id', $user->class_id)->where('is_published', 1)->first();
        if (! $assignment) {
            return redirect('/student/assignments')->with('flash', ['type' => 'danger', 'message' => 'Tugas tidak ditemukan atau bukan untuk kelas Anda.']);
        }
        $file = $request->file('attachment');
        $answer = trim((string) $request->input('answer_text'));
        if ($answer === '' && ! $file) {
            return redirect('/student/assignments')->with('flash', ['type' => 'warning', 'message' => 'Isi jawaban atau lampirkan file terlebih dahulu.']);
        }
        $allowedMimeExtensions = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        ];
        $maxBytes = (int) (config('app.upload_limit_mb', 10)) * 1024 * 1024;
        $detectedMime = null;
        if ($file) {
            if ($file->getSize() > $maxBytes) {
                return redirect('/student/assignments')->with('flash', ['type' => 'danger', 'message' => 'Ukuran file melebihi batas 10 MB.']);
            }
            $detectedMime = $file->getMimeType();
            if (! isset($allowedMimeExtensions[$detectedMime])) {
                return redirect('/student/assignments')->with('flash', ['type' => 'danger', 'message' => 'Jenis file tidak diizinkan. Gunakan PDF, JPG, PNG, DOCX, PPTX, atau XLSX.']);
            }
        }
        $storedName = null;
        $originalName = null;
        if ($file) {
            $safeExtension = $allowedMimeExtensions[$detectedMime];
            $storedName = Str::uuid()->toString().'.'.$safeExtension;
            $originalName = basename($file->getClientOriginalName());
            Storage::disk('uploads')->putFileAs('', $file, $storedName);
        }

        $existing = DB::table('assignment_submissions')->where('assignment_id', $assignment->id)->where('student_id', $user->id)->first();
        if ($existing) {
            DB::table('assignment_submission_versions')->insert([
                'submission_id' => $existing->id, 'assignment_id' => $assignment->id, 'student_id' => $user->id,
                'answer_text' => $existing->answer_text, 'stored_file_name' => $existing->stored_file_name,
                'original_file_name' => $existing->original_file_name, 'submitted_at' => $existing->submitted_at,
                'score' => $existing->score, 'feedback' => $existing->feedback, 'graded_at' => $existing->graded_at,
            ]);
        }
        DB::statement('INSERT INTO assignment_submissions (assignment_id, student_id, answer_text, stored_file_name, original_file_name, submitted_at)
            VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE answer_text=VALUES(answer_text), stored_file_name=COALESCE(VALUES(stored_file_name), stored_file_name),
            original_file_name=COALESCE(VALUES(original_file_name), original_file_name), submitted_at=NOW(), score=NULL, feedback=NULL, graded_by=NULL, graded_at=NULL',
            [$assignment->id, $user->id, $answer !== '' ? $answer : null, $storedName, $originalName]);

        Audit::log($request, 'student.assignment_submitted', 'assignment', $assignment->id, [
            'late' => strtotime((string) $assignment->due_at) < time(), 'versionArchived' => (bool) $existing,
        ]);
        $late = strtotime((string) $assignment->due_at) < time();
        return redirect('/student/assignments')->with('flash', ['type' => 'success', 'message' => $late ? 'Tugas berhasil dikirim (tercatat terlambat).' : 'Tugas berhasil dikirim.']);
    }

    public function history(Request $request, $id)
    {
        $user = $request->user();
        $assignment = DB::table('assignments')->where('id', (int) $id)->where('class_id', $user->class_id)->first();
        if (! $assignment) {
            return redirect('/student/assignments')->with('flash', ['type' => 'danger', 'message' => 'Tugas tidak ditemukan atau bukan untuk kelas Anda.']);
        }
        $versions = DB::table('assignment_submission_versions')
            ->where('assignment_id', $assignment->id)->where('student_id', $user->id)
            ->orderByDesc('id')->get();
        $current = DB::table('assignment_submissions as sub')
            ->join('assignments as a', 'a.id', '=', 'sub.assignment_id')
            ->where('sub.assignment_id', $assignment->id)->where('sub.student_id', $user->id)
            ->select('sub.answer_text', 'sub.original_file_name', 'sub.stored_file_name', 'sub.submitted_at',
                'sub.score', 'sub.feedback', 'sub.graded_at', 'a.max_score')
            ->first();
        return view('student.submission-history', compact('assignment', 'versions', 'current'));
    }

    public function grades(Request $request)
    {
        $user = $request->user();
        $grades = DB::select("
            SELECT * FROM (
                SELECT g.id, g.grade_type, g.title, g.score, g.max_score, g.recorded_at, g.note,
                    s.name AS subject_name, u.full_name AS teacher_name,
                    ROUND(g.score/g.max_score*100,1) AS percentage
                FROM grades g JOIN subjects s ON s.id=g.subject_id JOIN users u ON u.id=g.teacher_id
                WHERE g.student_id=?
                UNION ALL
                SELECT sub.id, 'task' AS grade_type, a.title, sub.score, a.max_score, DATE(sub.graded_at) AS recorded_at,
                    sub.feedback AS note, s.name AS subject_name, u.full_name AS teacher_name,
                    ROUND(sub.score/a.max_score*100,1) AS percentage
                FROM assignment_submissions sub JOIN assignments a ON a.id=sub.assignment_id
                    JOIN subjects s ON s.id=a.subject_id JOIN users u ON u.id=a.teacher_id
                WHERE sub.student_id=? AND sub.score IS NOT NULL
            ) AS all_grades ORDER BY recorded_at DESC, subject_name LIMIT 300", [$user->id, $user->id]);
        $averages = DB::select("
            SELECT subject_name, ROUND(AVG(percentage),1) AS average_score, COUNT(*) AS total_items FROM (
                SELECT s.name AS subject_name, g.score/g.max_score*100 AS percentage
                FROM grades g JOIN subjects s ON s.id=g.subject_id WHERE g.student_id=?
                UNION ALL
                SELECT s.name AS subject_name, sub.score/a.max_score*100 AS percentage
                FROM assignment_submissions sub JOIN assignments a ON a.id=sub.assignment_id JOIN subjects s ON s.id=a.subject_id
                WHERE sub.student_id=? AND sub.score IS NOT NULL
            ) AS all_scores GROUP BY subject_name ORDER BY subject_name", [$user->id, $user->id]);
        return view('student.grades', compact('grades', 'averages'));
    }

    public function report(Request $request)
    {
        $data = StudentReport::data($request->user()->id);
        return view('student.report', $data);
    }

    public function reportPrint(Request $request)
    {
        $data = StudentReport::data($request->user()->id);
        return view('reports.student-report', $data + ['backUrl' => '/student/report', 'pdfUrl' => '/student/report/pdf']);
    }

    public function reportPdf(Request $request)
    {
        $data = StudentReport::data($request->user()->id);
        $pdf = Pdf::loadView('reports.student-report-pdf', $data + [
            'generatedAt' => now(),
            'portalUrl' => config('app.url'),
        ])->setPaper('a4');
        return $pdf->stream('rapor-'.$data['student']->identifier.'.pdf');
    }
}


