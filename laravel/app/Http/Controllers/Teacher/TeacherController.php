<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Policies\AssignmentPolicy;
use App\Policies\AttendancePolicy;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TeacherController extends Controller
{
    private function assignedToTeacher(int $teacherId, int $classId, ?int $subjectId = null)
    {
        $query = DB::table('teaching_assignments')->where('teacher_id', $teacherId)->where('class_id', $classId);
        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }
        return $query->first();
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $assignments = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ta.teacher_id', $user->id)
            ->where('ay.is_active', 1)
            ->select('ta.id', 'c.id as class_id', 'c.name as class_name', 'l.code as level_code',
                's.id as subject_id', 's.name as subject_name', 'ay.name as year_name')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->orderBy('s.name')
            ->get();
        $announcements = DB::table('announcements as a')
            ->join('users as u', 'u.id', '=', 'a.created_by')
            ->where(function ($w) use ($user) {
                $w->whereIn('a.audience', ['all', 'teachers'])
                    ->orWhere(function ($c) use ($user) {
                        $c->where('a.audience', 'class')
                            ->whereIn('a.class_id', DB::table('teaching_assignments')->where('teacher_id', $user->id)->select('class_id'));
                    });
            })
            ->orderByDesc('a.published_at')->limit(5)
            ->select('a.title', 'a.body', 'a.published_at', 'u.full_name as creator_name')
            ->get();

        return view('teacher.dashboard', compact('assignments', 'announcements'));
    }

    public function attendanceIndex(Request $request)
    {
        $assignments = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->where('ay.is_active', 1)
            ->select('ta.id', 'c.id as class_id', 'c.name as class_name', 'l.code as level_code',
                's.id as subject_id', 's.name as subject_name', 'ay.name as year_name')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->orderBy('s.name')
            ->get();

        return view('teacher.attendance-index', compact('assignments'));
    }

    public function attendance(Request $request, $classId)
    {
        $classId = (int) $classId;
        $subjectId = (int) $request->query('subject_id');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? $request->query('date') : now()->toDateString();
        if (! $this->assignedToTeacher($request->user()->id, $classId, $subjectId)) {
            abort(403, 'Kelas atau mata pelajaran ini tidak ditugaskan kepada akun Anda.');
        }
        $schoolClass = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->where('c.id', $classId)->select('c.*', 'l.code as level_code')->first();
        $students = DB::table('users')->where('role', 'student')->where('class_id', $classId)->where('is_active', 1)->orderBy('full_name')->get();
        $sessionRows = DB::table('attendance_sessions as s')
            ->leftJoin('attendance_records as ar', 'ar.session_id', '=', 's.id')
            ->where('s.class_id', $classId)->where('s.subject_id', $subjectId)
            ->where('s.teacher_id', $request->user()->id)->where('s.attendance_date', $date)
            ->select('s.id', 's.attendance_date', 'ar.student_id', 'ar.status', 'ar.checked_in_at', 'ar.note')
            ->get();
        $existing = $sessionRows->filter(fn ($row) => $row->student_id !== null)->keyBy('student_id');
        $sessionExists = $sessionRows->isNotEmpty();

        return view('teacher.attendance', compact('schoolClass', 'students', 'existing', 'date', 'subjectId', 'sessionExists'));
    }

    public function saveAttendance(Request $request, $classId)
    {
        $classId = (int) $classId;
        $subjectId = (int) $request->input('subject_id');
        $date = (string) $request->input('attendance_date');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! $this->assignedToTeacher($request->user()->id, $classId, $subjectId)) {
            return redirect('/teacher')->with('flash', ['type' => 'danger', 'message' => 'Tanggal, kelas, atau mata pelajaran tidak valid.']);
        }
        $sessionId = DB::transaction(function () use ($request, $classId, $subjectId, $date) {
            $session = DB::table('attendance_sessions')->where([
                'class_id' => $classId, 'subject_id' => $subjectId, 'teacher_id' => $request->user()->id, 'attendance_date' => $date,
            ])->lockForUpdate()->first();
            $sessionId = $session?->id;
            if (! $sessionId) {
                $sessionId = DB::table('attendance_sessions')->insertGetId([
                    'class_id' => $classId, 'subject_id' => $subjectId, 'teacher_id' => $request->user()->id,
                    'attendance_date' => $date, 'starts_at' => $request->input('starts_at') ?: null,
                    'notes' => $request->input('notes') ?: null,
                ]);
            }
            $studentIds = DB::table('users')->where('role', 'student')->where('class_id', $classId)->where('is_active', 1)->pluck('id');
            $statuses = (array) $request->input('status', []);
            $times = (array) $request->input('checked_in_at', []);
            $notes = (array) $request->input('note', []);
            $allowed = ['present', 'late', 'sick', 'permission', 'absent'];
            foreach ($studentIds as $studentId) {
                $key = 'id_'.$studentId;
                $status = in_array($statuses[$key] ?? null, $allowed, true) ? $statuses[$key] : 'absent';
                $time = ! empty($times[$key]) ? substr((string) $times[$key], 0, 5) : null;
                $checkedInAt = $time ? "{$date} {$time}:00" : null;
                DB::statement('INSERT INTO attendance_records (session_id, student_id, status, checked_in_at, note, marked_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE status=VALUES(status), checked_in_at=VALUES(checked_in_at), note=VALUES(note), marked_by=VALUES(marked_by)',
                    [$sessionId, $studentId, $status, $checkedInAt, mb_substr((string) ($notes[$key] ?? ''), 0, 500), $request->user()->id]);
            }
            return [$sessionId, $studentIds->count()];
        });
        [$sessionId, $total] = $sessionId;
        Audit::log($request, 'teacher.attendance_saved', 'attendance_session', $sessionId, ['classId' => $classId, 'subjectId' => $subjectId, 'date' => $date, 'totalStudents' => $total]);
        return redirect("/teacher/attendance/{$classId}?subject_id={$subjectId}&date={$date}")
            ->with('flash', ['type' => 'success', 'message' => "Absensi berhasil disimpan untuk {$total} siswa."]);
    }

    public function assignments(Request $request)
    {
        $assignments = DB::table('assignments as a')
            ->join('classes as c', 'c.id', '=', 'a.class_id')
            ->join('subjects as s', 's.id', '=', 'a.subject_id')
            ->where('a.teacher_id', $request->user()->id)
            ->select('a.*', 'c.name as class_name', 's.name as subject_name',
                DB::raw('(SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id=a.id) as submission_count'))
            ->orderByDesc('a.created_at')->limit(100)->get();
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        return view('teacher.assignments', compact('assignments', 'options'));
    }

    public function storeAssignment(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'min:1'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'due_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:1000'],
        ]);
        if (! $this->assignedToTeacher($request->user()->id, (int) $data['class_id'], (int) $data['subject_id'])) {
            return redirect('/teacher/assignments')->with('flash', ['type' => 'danger', 'message' => 'Data tugas tidak valid atau kelas bukan tanggung jawab Anda.']);
        }
        $due = str_replace('T', ' ', $data['due_at']).':00';
        $id = DB::table('assignments')->insertGetId([
            'class_id' => $data['class_id'], 'subject_id' => $data['subject_id'], 'teacher_id' => $request->user()->id,
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'due_at' => $due,
            'max_score' => $data['max_score'], 'is_published' => $request->boolean('is_published') ? 1 : 0,
        ]);
        Audit::log($request, 'teacher.assignment_created', 'assignment', $id, ['classId' => (int) $data['class_id'], 'subjectId' => (int) $data['subject_id']]);
        return redirect('/teacher/assignments')->with('flash', ['type' => 'success', 'message' => 'Tugas berhasil dibuat dan dipublikasikan sesuai pengaturan.']);
    }

    public function gradebook(Request $request)
    {
        $classId = (int) $request->query('class_id', 0);
        $subjectId = (int) $request->query('subject_id', 0);
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        $students = collect();
        if ($classId && $subjectId && $this->assignedToTeacher($request->user()->id, $classId, $subjectId)) {
            $students = DB::table('users as u')
                ->where('u.role', 'student')->where('u.class_id', $classId)->where('u.is_active', 1)
                ->select('u.id', 'u.identifier', 'u.full_name')
                ->selectRaw('(SELECT ROUND(AVG(g.score/g.max_score*100),1) FROM grades g WHERE g.student_id=u.id AND g.subject_id=?) AS average_score', [$subjectId])
                ->orderBy('u.full_name')->get();
        }
        return view('teacher.gradebook', compact('options', 'students', 'classId', 'subjectId'));
    }

    public function storeGrades(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'min:1'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'grade_type' => ['required', 'in:daily,task,quiz,midterm,final,practice,project'],
            'title' => ['required', 'string', 'min:1', 'max:160'],
            'max_score' => ['required', 'numeric', 'gt:0'],
            'recorded_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $classId = (int) $data['class_id'];
        $subjectId = (int) $data['subject_id'];
        if (! $this->assignedToTeacher($request->user()->id, $classId, $subjectId)) {
            return redirect('/teacher/gradebook')->with('flash', ['type' => 'danger', 'message' => 'Informasi penilaian tidak valid.']);
        }
        $scores = (array) $request->input('score', []);
        $maxScore = (float) $data['max_score'];
        $counts = DB::transaction(function () use ($request, $data, $classId, $subjectId, $scores, $maxScore) {
            $inserted = 0;
            $updated = 0;
            $studentIds = DB::table('users')->where('role', 'student')->where('class_id', $classId)->where('is_active', 1)->pluck('id');
            foreach ($studentIds as $studentId) {
                $raw = $scores['id_'.$studentId] ?? null;
                if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                    continue;
                }
                $score = (float) $raw;
                if ($score < 0 || $score > $maxScore) {
                    continue;
                }
                $existing = DB::table('grades')->where([
                    'class_id' => $classId, 'subject_id' => $subjectId, 'student_id' => $studentId,
                    'grade_type' => $data['grade_type'], 'title' => $data['title'],
                ])->orderByDesc('id')->lockForUpdate()->first();
                if ($existing) {
                    DB::table('grades')->where('id', $existing->id)->update([
                        'teacher_id' => $request->user()->id, 'score' => $score, 'max_score' => $maxScore,
                        'recorded_at' => $data['recorded_at'], 'note' => $data['note'] ?? null,
                    ]);
                    $updated++;
                } else {
                    DB::table('grades')->insert([
                        'class_id' => $classId, 'subject_id' => $subjectId, 'student_id' => $studentId,
                        'teacher_id' => $request->user()->id, 'grade_type' => $data['grade_type'], 'title' => $data['title'],
                        'score' => $score, 'max_score' => $maxScore, 'recorded_at' => $data['recorded_at'], 'note' => $data['note'] ?? null,
                    ]);
                    $inserted++;
                }
            }
            return [$inserted, $updated];
        });
        [$inserted, $updated] = $counts;
        $saved = $inserted + $updated;
        Audit::log($request, 'teacher.grades_recorded', 'grade', null, ['classId' => $classId, 'subjectId' => $subjectId, 'count' => $saved, 'inserted' => $inserted, 'updated' => $updated, 'title' => $data['title']]);
        return redirect("/teacher/gradebook?class_id={$classId}&subject_id={$subjectId}")
            ->with('flash', ['type' => 'success', 'message' => "{$saved} nilai berhasil disimpan."]);
    }

    public function submissions(Request $request)
    {
        $submissions = DB::table('assignment_submissions as sub')
            ->join('assignments as a', 'a.id', '=', 'sub.assignment_id')
            ->join('users as u', 'u.id', '=', 'sub.student_id')
            ->join('classes as c', 'c.id', '=', 'a.class_id')
            ->join('subjects as s', 's.id', '=', 'a.subject_id')
            ->where('a.teacher_id', $request->user()->id)
            ->select('sub.*', 'a.title as assignment_title', 'a.max_score', 'u.full_name as student_name',
                'u.identifier as student_number', 'c.name as class_name', 's.name as subject_name')
            ->orderByDesc('sub.submitted_at')->limit(200)->get();
        return view('teacher.submissions', compact('submissions'));
    }

    public function gradeSubmission(Request $request, $id)
    {
        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);
        $row = DB::table('assignment_submissions as sub')
            ->join('assignments as a', 'a.id', '=', 'sub.assignment_id')
            ->where('sub.id', (int) $id)->where('a.teacher_id', $request->user()->id)
            ->select('sub.id', 'a.max_score')->first();
        if (! $row || $data['score'] > $row->max_score) {
            return redirect('/teacher/submissions')->with('flash', ['type' => 'danger', 'message' => 'Nilai tidak valid atau pengumpulan bukan dari tugas Anda.']);
        }
        DB::table('assignment_submissions')->where('id', $row->id)->update([
            'score' => $data['score'], 'feedback' => $data['feedback'] ?? null,
            'graded_by' => $request->user()->id, 'graded_at' => now(),
        ]);
        Audit::log($request, 'teacher.submission_graded', 'assignment_submission', $row->id, ['score' => (float) $data['score']]);
        return redirect('/teacher/submissions')->with('flash', ['type' => 'success', 'message' => 'Nilai tugas berhasil disimpan.']);
    }

    public function destroyAssignment(Request $request, $id)
    {
        $assignment = DB::table('assignments')->where('id', (int) $id)->first();
        if (! $assignment) {
            return redirect('/teacher/assignments')->with('flash', ['type' => 'danger', 'message' => 'Tugas tidak ditemukan.']);
        }
        if (! app(AssignmentPolicy::class)->manage($request->user(), $assignment)) {
            abort(403);
        }
        $files = DB::table('assignment_submissions')->where('assignment_id', $assignment->id)->whereNotNull('stored_file_name')->pluck('stored_file_name')
            ->merge(DB::table('assignment_submission_versions')->where('assignment_id', $assignment->id)->whereNotNull('stored_file_name')->pluck('stored_file_name'))
            ->unique();
        DB::table('assignments')->where('id', $assignment->id)->delete();
        $removed = 0;
        foreach ($files as $file) {
            if (Storage::disk('uploads')->exists($file)) {
                Storage::disk('uploads')->delete($file);
                $removed++;
            }
        }
        Audit::log($request, 'teacher.assignment_deleted', 'assignment', $assignment->id, ['title' => $assignment->title, 'files_removed' => $removed]);
        return redirect('/teacher/assignments')->with('flash', ['type' => 'success', 'message' => 'Tugas beserta pengumpulannya berhasil dihapus.']);
    }

    public function destroyAttendance(Request $request, $classId)
    {
        $classId = (int) $classId;
        $subjectId = (int) $request->input('subject_id');
        $date = (string) $request->input('attendance_date');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! $this->assignedToTeacher($request->user()->id, $classId, $subjectId)) {
            return redirect('/teacher')->with('flash', ['type' => 'danger', 'message' => 'Tanggal, kelas, atau mata pelajaran tidak valid.']);
        }
        $session = DB::table('attendance_sessions')->where([
            'class_id' => $classId, 'subject_id' => $subjectId, 'attendance_date' => $date,
        ])->orderBy('id')->first();
        if (! $session) {
            return redirect("/teacher/attendance/{$classId}?subject_id={$subjectId}&date={$date}")
                ->with('flash', ['type' => 'warning', 'message' => 'Tidak ada absensi tersimpan pada tanggal tersebut.']);
        }
        if (! app(AttendancePolicy::class)->manage($request->user(), $session)) {
            abort(403);
        }
        DB::table('attendance_sessions')->where('id', $session->id)->delete();
        Audit::log($request, 'teacher.attendance_deleted', 'attendance_session', $session->id, ['classId' => $classId, 'subjectId' => $subjectId, 'date' => $date]);
        return redirect("/teacher/attendance/{$classId}?subject_id={$subjectId}&date={$date}")
            ->with('flash', ['type' => 'success', 'message' => 'Absensi tanggal tersebut berhasil dihapus.']);
    }
}


