<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Policies\AssignmentPolicy;
use App\Policies\AttendancePolicy;
use App\Support\Audit;
use App\Support\DocSign;
use App\Support\Notify;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
                'class_id' => $classId, 'subject_id' => $subjectId, 'attendance_date' => $date,
            ])->lockForUpdate()->first();
            $sessionId = $session?->id;
            if (! $sessionId) {
                $sessionId = DB::table('attendance_sessions')->insertGetId([
                    'class_id' => $classId, 'subject_id' => $subjectId, 'teacher_id' => $request->user()->id,
                    'submitted_by' => $request->user()->id, 'source_role' => 'teacher',
                    'confirmation_status' => 'confirmed', 'confirmed_by' => $request->user()->id, 'confirmed_at' => now(),
                    'attendance_date' => $date, 'starts_at' => $request->input('starts_at') ?: null,
                    'notes' => $request->input('notes') ?: null, 'created_at' => now(),
                ]);
            } else {
                DB::table('attendance_sessions')->where('id', $sessionId)->update([
                    'submitted_by' => $request->user()->id, 'source_role' => 'teacher',
                    'confirmation_status' => 'confirmed', 'confirmed_by' => $request->user()->id, 'confirmed_at' => now(),
                    'starts_at' => $request->input('starts_at') ?: null, 'notes' => $request->input('notes') ?: null,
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

    private function constrainAssignmentTargets($query, string $assignmentAlias, string $studentAlias)
    {
        return $query->where($studentAlias.'.role', 'student')
            ->where($studentAlias.'.is_active', 1)
            ->whereColumn($studentAlias.'.class_id', $assignmentAlias.'.class_id')
            ->whereNotExists(function ($q) use ($assignmentAlias, $studentAlias) {
                $q->selectRaw('1')->from('assignment_exclusions as ex')
                    ->whereColumn('ex.assignment_id', $assignmentAlias.'.id')
                    ->whereColumn('ex.student_id', $studentAlias.'.id');
            })
            ->where(function ($scope) use ($assignmentAlias, $studentAlias) {
                $scope->whereExists(function ($q) use ($assignmentAlias, $studentAlias) {
                    $q->selectRaw('1')->from('assignment_recipients as ar')
                        ->whereColumn('ar.assignment_id', $assignmentAlias.'.id')
                        ->whereColumn('ar.student_id', $studentAlias.'.id');
                })->orWhere(function ($classRecipients) use ($assignmentAlias) {
                    $classRecipients->whereNotExists(function ($q) use ($assignmentAlias) {
                        $q->selectRaw('1')->from('assignment_recipients as individual')
                            ->whereColumn('individual.assignment_id', $assignmentAlias.'.id')
                            ->whereNotNull('individual.student_id');
                    })->where(function ($allClass) use ($assignmentAlias) {
                        $allClass->whereNotExists(function ($q) use ($assignmentAlias) {
                            $q->selectRaw('1')->from('assignment_recipients as any_recipient')
                                ->whereColumn('any_recipient.assignment_id', $assignmentAlias.'.id');
                        })->orWhereExists(function ($q) use ($assignmentAlias) {
                            $q->selectRaw('1')->from('assignment_recipients as class_recipient')
                                ->whereColumn('class_recipient.assignment_id', $assignmentAlias.'.id')
                                ->whereColumn('class_recipient.class_id', $assignmentAlias.'.class_id')
                                ->whereNull('class_recipient.student_id');
                        });
                    });
                });
            });
    }

    public function assignments(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:180'],
            'class_id' => ['nullable', 'integer', 'min:1'],
            'subject_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:draft,scheduled,published'],
            'created_from' => ['nullable', 'date_format:Y-m-d'],
            'created_to' => ['nullable', 'date_format:Y-m-d'],
            'due_from' => ['nullable', 'date_format:Y-m-d'],
            'due_to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $targetCounts = DB::table('assignments as target_assignment')
            ->join('users as target_student', 'target_student.class_id', '=', 'target_assignment.class_id')
            ->whereColumn('target_assignment.id', 'a.id');
        $this->constrainAssignmentTargets($targetCounts, 'target_assignment', 'target_student');
        $targetCounts->selectRaw('COUNT(DISTINCT target_student.id)');

        $submittedCounts = DB::table('assignments as target_assignment')
            ->join('assignment_submissions as target_submission', 'target_submission.assignment_id', '=', 'target_assignment.id')
            ->join('users as target_student', 'target_student.id', '=', 'target_submission.student_id')
            ->whereColumn('target_assignment.id', 'a.id');
        $this->constrainAssignmentTargets($submittedCounts, 'target_assignment', 'target_student');
        $submittedCounts->selectRaw('COUNT(DISTINCT target_student.id)');

        $assignmentsQuery = DB::table('assignments as a')
            ->join('classes as c', 'c.id', '=', 'a.class_id')
            ->join('subjects as s', 's.id', '=', 'a.subject_id')
            ->where('a.teacher_id', $request->user()->id)
            ->select('a.*', 'c.name as class_name', 's.name as subject_name')
            ->selectSub($targetCounts, 'target_count')
            ->selectSub($submittedCounts, 'submission_count');
        if (!empty($filters['search'])) {
            $assignmentsQuery->where('a.title', 'like', '%'.$filters['search'].'%');
        }
        foreach (['class_id' => 'a.class_id', 'subject_id' => 'a.subject_id', 'status' => 'a.status'] as $filter => $column) {
            if (!empty($filters[$filter])) {
                $assignmentsQuery->where($column, $filters[$filter]);
            }
        }
        foreach (['created_from' => 'a.created_at', 'created_to' => 'a.created_at', 'due_from' => 'a.due_at', 'due_to' => 'a.due_at'] as $filter => $column) {
            if (!empty($filters[$filter])) {
                $from = substr($filter, -5) === '_from';
                $date = $from
                    ? $filters[$filter]
                    : (new \DateTimeImmutable($filters[$filter], new \DateTimeZone(config('app.timezone'))))->modify('+1 day')->format('Y-m-d');
                $assignmentsQuery->where($column, $from ? '>=' : '<', $date.' 00:00:00');
            }
        }
        $assignments = $assignmentsQuery->orderByDesc('a.created_at')->orderByDesc('a.id')->paginate(20)->withQueryString();
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        return view('teacher.assignments', ['assignments' => $assignments, 'options' => $options, 'createMode' => false, 'filters' => $filters]);
    }

    public function createAssignment(Request $request)
    {
        $assignments = collect();
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        return view('teacher.assignments', compact('assignments', 'options') + ['createMode' => true, 'filters' => []]);
    }

    public function storeAssignment(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'assignment_type' => ['nullable', 'in:legacy,mcq,essay,mixed'],
            'kind' => ['nullable', 'in:harian,pr,tugas'],
            'due_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'publish_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'max_score' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'targets' => ['nullable', 'array'],
            'targets.*' => ['string'],
            'class_id' => ['nullable', 'integer', 'min:1'],
            'subject_id' => ['nullable', 'integer', 'min:1'],
            'exclude_identifiers' => ['nullable', 'string', 'max:2000'],
            'student_identifiers' => ['nullable', 'string', 'max:4000'],
            'recipient_mode' => ['nullable', 'in:classes,all_taught,students'],
            'allow_resubmit' => ['nullable', 'boolean'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'publish_action' => ['nullable', 'in:draft,publish,schedule'],
            'questions' => ['nullable', 'array'],
        ]);

        $assignmentType = $data['assignment_type'] ?? 'legacy';
        $kind = $data['kind'] ?? 'tugas';
        $recipientMode = $data['recipient_mode'] ?? 'classes';
        $teacherId = $request->user()->id;

        $targets = collect((array) $request->input('targets', []))
            ->filter(fn ($v) => is_string($v) && str_contains($v, '|'))
            ->map(function ($v) {
                [$classId, $subjectId] = array_pad(explode('|', $v, 2), 2, null);
                return ['class_id' => (int) $classId, 'subject_id' => (int) $subjectId];
            })
            ->filter(fn ($t) => $t['class_id'] > 0 && $t['subject_id'] > 0)
            ->unique(fn ($t) => $t['class_id'].'-'.$t['subject_id'])
            ->values();

        // Backward compat (form lama)
        if ($targets->isEmpty() && $request->filled('class_id') && $request->filled('subject_id')) {
            $targets = collect([['class_id' => (int) $request->input('class_id'), 'subject_id' => (int) $request->input('subject_id')]]);
        }

        // all_taught: semua kelas/mapel yang diampu guru
        if ($recipientMode === 'all_taught') {
            $targets = DB::table('teaching_assignments as ta')
                ->where('ta.teacher_id', $teacherId)
                ->select('ta.class_id', 'ta.subject_id')->get()
                ->map(fn($r) => ['class_id' => (int)$r->class_id, 'subject_id' => (int)$r->subject_id])
                ->unique(fn ($t) => $t['class_id'].'-'.$t['subject_id'])->values();
        }

        if ($targets->isEmpty()) {
            return redirect('/teacher/assignments/create')->withInput()->with('flash', ['type' => 'danger', 'message' => 'Pilih minimal satu kelas/mapel tujuan.']);
        }
        foreach ($targets as $t) {
            if (! $this->assignedToTeacher($teacherId, $t['class_id'], $t['subject_id'])) {
                return redirect('/teacher/assignments/create')->withInput()->with('flash', ['type' => 'danger', 'message' => 'Ada kelas/mapel yang bukan tanggung jawab Anda.']);
            }
        }

        // Individual students (optional)
        $studentIdentifiers = collect(preg_split('/[\s,;]+/', (string) $request->input('student_identifiers', ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($v) => trim($v))->filter()->unique()->values();
        $targetStudents = collect();
        if ($studentIdentifiers->isNotEmpty() || $recipientMode === 'students') {
            if ($studentIdentifiers->isEmpty()) {
                return redirect('/teacher/assignments/create')->withInput()->with('flash', ['type' => 'danger', 'message' => 'Isi nomor induk siswa untuk pengiriman perorangan.']);
            }
            $targetStudents = DB::table('users')->whereIn('identifier', $studentIdentifiers->all())->where('role', 'student')->get(['id','identifier','class_id','full_name']);
            $missing = $studentIdentifiers->diff($targetStudents->pluck('identifier'));
            if ($missing->isNotEmpty()) {
                return redirect('/teacher/assignments/create')->withInput()->with('flash', ['type' => 'danger', 'message' => 'Siswa tidak ditemukan: '.$missing->implode(', ')]);
            }
            // Pastikan siswa berada di kelas target yang diampu guru
            $allowedClassIds = $targets->pluck('class_id')->unique()->values();
            $outside = $targetStudents->filter(fn($s) => !$allowedClassIds->contains((int)$s->class_id));
            if ($outside->isNotEmpty()) {
                return redirect('/teacher/assignments/create')->withInput()->with('flash', ['type' => 'danger', 'message' => 'Ada siswa yang tidak berada di kelas tujuan yang dipilih: '.$outside->pluck('identifier')->implode(', ')]);
            }
        }

        $excludeIdentifiers = collect(preg_split('/[\s,;]+/', (string) $request->input('exclude_identifiers', ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($v) => trim($v))->filter()->unique()->values();
        $excludedUsers = $excludeIdentifiers->isEmpty()
            ? collect()
            : DB::table('users')->whereIn('identifier', $excludeIdentifiers->all())->where('role', 'student')->get(['id', 'identifier', 'class_id']);

        // Build questions
        $questionsInput = (array) $request->input('questions', []);
        $builtQuestions = [];
        $totalPoints = 0.0;
        foreach ($questionsInput as $qi => $q) {
            $qType = in_array(($q['type'] ?? ''), ['mcq','essay'], true) ? $q['type'] : null;
            $prompt = trim((string)($q['prompt'] ?? ''));
            if (!$qType || $prompt === '') continue;
            $points = (float)($q['points'] ?? 1);
            if ($points <= 0) $points = 1;
            $rubric = trim((string)($q['rubric'] ?? ''));
            $options = [];
            if ($qType === 'mcq') {
                $opts = (array)($q['options'] ?? []);
                $letters = range('A','Z');
                $oi = 0;
                $correctCount = 0;
                foreach ($opts as $opt) {
                    $text = trim((string)($opt['text'] ?? ''));
                    if ($text === '') continue;
                    $isCorrect = !empty($opt['is_correct']);
                    if ($isCorrect) $correctCount++;
                    $options[] = ['option_key'=>$letters[$oi] ?? (string)($oi+1), 'option_text'=>$text, 'is_correct'=>$isCorrect?1:0, 'order_no'=>$oi+1];
                    $oi++;
                }
                if (count($options) < 2) {
                    return redirect('/teacher/assignments/create')->withInput()->with('flash', ['type'=>'danger','message'=>'Soal pilihan ganda harus memiliki minimal 2 opsi jawaban.']);
                }
                // kunci jawaban boleh kosong (warning di UI), tapi jika ada is_correct harus valid
            }
            $builtQuestions[] = ['type'=>$qType,'prompt'=>$prompt,'rubric'=>$rubric!==''?$rubric:null,'points'=>$points,'options'=>$options];
            $totalPoints += $points;
        }

        if (in_array($assignmentType, ['mcq','essay','mixed'], true) && empty($builtQuestions)) {
            return redirect('/teacher/assignments/create')->withInput()->with('flash',['type'=>'danger','message'=>'Tambahkan minimal satu soal untuk tipe tugas ini.']);
        }
        if ($assignmentType === 'mcq' && collect($builtQuestions)->contains(fn($q)=>$q['type']!=='mcq')) {
            return redirect('/teacher/assignments/create')->withInput()->with('flash',['type'=>'danger','message'=>'Tipe Pilihan Ganda hanya boleh berisi soal pilihan ganda.']);
        }
        if ($assignmentType === 'essay' && collect($builtQuestions)->contains(fn($q)=>$q['type']!=='essay')) {
            return redirect('/teacher/assignments/create')->withInput()->with('flash',['type'=>'danger','message'=>'Tipe Esai hanya boleh berisi soal esai.']);
        }

        $due = str_replace('T', ' ', $data['due_at']).':00';
        $startsAt = !empty($data['starts_at']) ? str_replace('T',' ',$data['starts_at']).':00' : null;
        $publishAt = !empty($data['publish_at']) ? str_replace('T',' ',$data['publish_at']).':00' : null;
        $publishAction = $data['publish_action'] ?? ($request->boolean('is_published') ? 'publish' : 'draft');
        $isPublished = $publishAction === 'publish' ? 1 : 0;
        $status = $publishAction === 'schedule' ? 'scheduled' : ($publishAction === 'publish' ? 'published' : 'draft');
        $publishedAt = $isPublished ? now() : null;
        $maxScore = isset($data['max_score']) && $data['max_score'] !== null ? (float)$data['max_score'] : ($totalPoints > 0 ? $totalPoints : 100);

        $warnTargets = $targets->map(fn($t)=>['teacher_id'=>$teacherId,'class_id'=>$t['class_id'],'subject_id'=>$t['subject_id']])->all();
        $warn = $this->scheduleWarning($warnTargets, $kind, $data['due_at'], $request->boolean('confirm_schedule_warning'));
        if ($warn) return redirect('/teacher/assignments/create')->withInput()->with('flash',['type'=>'warning','message'=>$warn]);

        $created = [];
        $excludedCount = 0;
        DB::transaction(function () use ($request, $data, $targets, $teacherId, $due, $startsAt, $publishAt, $publishedAt, $status, $isPublished, $maxScore, $assignmentType, $kind, $excludedUsers, $targetStudents, $recipientMode, $builtQuestions, &$created, &$excludedCount) {
            foreach ($targets as $t) {
                $id = DB::table('assignments')->insertGetId([
                    'class_id' => $t['class_id'], 'subject_id' => $t['subject_id'], 'teacher_id' => $teacherId,
                    'title' => $data['title'], 'description' => $data['description'] ?? null,
                    'assignment_type' => $assignmentType, 'kind' => $kind,
                    'due_at' => $due, 'starts_at' => $startsAt, 'publish_at' => $publishAt, 'published_at' => $publishedAt,
                    'max_score' => $maxScore, 'is_published' => $isPublished, 'status' => $status,
                    'shuffle_questions' => $request->boolean('shuffle_questions') ? 1 : 0,
                    'shuffle_options' => $request->boolean('shuffle_options') ? 1 : 0,
                    'allow_resubmit' => $request->boolean('allow_resubmit', true) ? 1 : 0,
                ]);
                $created[] = ['id' => $id, 'class_id' => $t['class_id'], 'subject_id' => $t['subject_id']];

                // recipients
                $studentsInClass = $targetStudents->where('class_id', $t['class_id']);
                if ($recipientMode === 'students' && $studentsInClass->isNotEmpty()) {
                    foreach ($studentsInClass as $stu) {
                        DB::table('assignment_recipients')->insertOrIgnore([
                            'assignment_id'=>$id,'class_id'=>$t['class_id'],'student_id'=>$stu->id,'created_at'=>now(),'updated_at'=>now()
                        ]);
                    }
                } else {
                    DB::table('assignment_recipients')->insertOrIgnore([
                        'assignment_id'=>$id,'class_id'=>$t['class_id'],'student_id'=>null,'created_at'=>now(),'updated_at'=>now()
                    ]);
                }

                // exclusions
                $targetExclusions = $excludedUsers->where('class_id', $t['class_id']);
                foreach ($targetExclusions as $stu) {
                    if (DB::getSchemaBuilder()->hasTable('assignment_exclusions')) {
                        DB::table('assignment_exclusions')->insertOrIgnore([
                            'assignment_id' => $id,
                            'student_id' => $stu->id,
                            'created_by' => $teacherId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $excludedCount++;
                    }
                }

                // questions
                $order = 1;
                foreach ($builtQuestions as $q) {
                    $qid = DB::table('assignment_questions')->insertGetId([
                        'assignment_id'=>$id,'type'=>$q['type'],'prompt'=>$q['prompt'],'rubric'=>$q['rubric'],
                        'points'=>$q['points'],'order_no'=>$order,'image_path'=>null,'created_at'=>now(),'updated_at'=>now()
                    ]);
                    foreach ($q['options'] as $opt) {
                        DB::table('assignment_question_options')->insert([
                            'question_id'=>$qid,'option_key'=>$opt['option_key'],'option_text'=>$opt['option_text'],
                            'is_correct'=>$opt['is_correct'],'order_no'=>$opt['order_no'],'created_at'=>now(),'updated_at'=>now()
                        ]);
                    }
                    $order++;
                }

                Audit::log($request, 'teacher.assignment_created', 'assignment', $id, ['classId' => $t['class_id'], 'subjectId' => $t['subject_id'], 'excluded' => $targetExclusions->count(), 'type'=>$assignmentType, 'questions'=>count($builtQuestions)]);
            }
        });

        if ($isPublished && !empty($created)) {
            foreach ($created as $row) {
                $class = DB::table('classes')->where('id', $row['class_id'])->select('name')->first();
                $subject = DB::table('subjects')->where('id', $row['subject_id'])->select('name')->first();
                $className = $class->name ?? 'Kelas';
                $subjectName = $subject->name ?? 'Mata pelajaran';
                $excludedIds = DB::getSchemaBuilder()->hasTable('assignment_exclusions')
                    ? DB::table('assignment_exclusions')->where('assignment_id', $row['id'])->pluck('student_id')->all()
                    : [];
                $recipientStudents = DB::table('assignment_recipients')->where('assignment_id', $row['id'])->whereNotNull('student_id')->pluck('student_id')->all();
                $q = DB::table('users')->where('role', 'student')->where('class_id', $row['class_id'])->where('status', 'active');
                if (!empty($recipientStudents)) $q->whereIn('id', $recipientStudents);
                $studentIds = $q->pluck('id')->all();
                if (!empty($excludedIds)) $studentIds = array_values(array_diff($studentIds, $excludedIds));
                \App\Support\Notify::sendMany(
                    $studentIds,
                    'Tugas baru: ' . $data['title'],
                    $subjectName . ' - ' . $className . '. Tenggat: ' . str_replace('T', ' ', $data['due_at']) . '.',
                    '/student/assignments',
                    'assignment_new',
                    ['assignment_id' => $row['id']]
                );
            }
        }

        $msg = count($created) > 1
            ? 'Tugas berhasil dibuat untuk ' . count($created) . ' kelas/mapel.'
            : 'Tugas berhasil disimpan.';
        if ($assignmentType !== 'legacy' && empty($builtQuestions)) $msg .= ' (Tanpa soal digital.)';
        if ($excludedCount > 0) $msg .= ' ' . $excludedCount . ' siswa dikecualikan.';
        return redirect('/teacher/assignments')->with('flash', ['type' => 'success', 'message' => $msg]);
    }
    private function scheduleWarning(array $targets, string $kind, string $dueAt, bool $confirm = false): ?string
    {
        $dueTs = strtotime(str_replace('T', ' ', $dueAt) . ':00');
        if (!$dueTs) return null;
        $hours = ($dueTs - time()) / 3600;
        if ($kind === 'pr' && $hours > 24) return null;
        if ($hours > 24) return null;

        $day = (int) date('N', time());
        $now = date('H:i:s');
        $hasScheduleNow = false;
        foreach ($targets as $t) {
            $ta = DB::table('teaching_assignments')
                ->where('teacher_id', $t['teacher_id'])->where('class_id', $t['class_id'])->where('subject_id', $t['subject_id'])->first();
            if (!$ta) continue;
            $rows = DB::table('timetable')->where('teaching_assignment_id', $ta->id)->where('day_of_week', $day)->get();
            foreach ($rows as $r) {
                if ($now >= $r->starts_at && $now <= $r->ends_at) { $hasScheduleNow = true; break 2; }
            }
        }
        if ($hasScheduleNow) return null;
        if ($confirm) return null;
        return 'Jadwal pengiriman tugas tidak sesuai dengan jadwal mengajar mata pelajaran ini dan tenggat kurang dari/sama dengan 24 jam. Centang konfirmasi untuk tetap menerbitkan.';
    }

    public function showAssignment(Request $request, $id)
    {
        $assignment = DB::table('assignments as a')
            ->join('classes as c','c.id','=','a.class_id')
            ->join('subjects as s','s.id','=','a.subject_id')
            ->where('a.id', (int)$id)->where('a.teacher_id', $request->user()->id)
            ->select('a.*','c.name as class_name','s.name as subject_name')->first();
        if (!$assignment) return redirect('/teacher/assignments')->with('flash',['type'=>'danger','message'=>'Tugas tidak ditemukan.']);
        $questions = DB::table('assignment_questions')->where('assignment_id',$assignment->id)->orderBy('order_no')->get();
        $qIds = $questions->pluck('id')->all();
        $qOptions = !empty($qIds) ? DB::table('assignment_question_options')->whereIn('question_id',$qIds)->orderBy('order_no')->get()->groupBy('question_id') : collect();
        $recipients = DB::table('assignment_recipients as ar')
            ->leftJoin('users as u','u.id','=','ar.student_id')
            ->where('ar.assignment_id',$assignment->id)
            ->select('ar.*','u.full_name as student_name','u.identifier as student_identifier')->get();
        $targetCountQuery = DB::table('assignments as a')
            ->join('users as u', 'u.class_id', '=', 'a.class_id')
            ->where('a.id', $assignment->id);
        $this->constrainAssignmentTargets($targetCountQuery, 'a', 'u');
        $targetCount = (int) $targetCountQuery->distinct()->count('u.id');
        $submittedCountQuery = DB::table('assignments as a')
            ->join('users as u', 'u.class_id', '=', 'a.class_id')
            ->join('assignment_submissions as sub', function ($join) {
                $join->on('sub.assignment_id', '=', 'a.id')->on('sub.student_id', '=', 'u.id');
            })
            ->where('a.id', $assignment->id);
        $this->constrainAssignmentTargets($submittedCountQuery, 'a', 'u');
        $submissionCount = (int) $submittedCountQuery->distinct()->count('u.id');

        $submissionFilter = $request->query('submission_status', 'all');
        abort_unless(in_array($submissionFilter, ['all', 'submitted', 'missing', 'late', 'pending_review', 'graded', 'revision'], true), 422);
        $studentRowsQuery = DB::table('assignments as a')
            ->join('users as u', 'u.class_id', '=', 'a.class_id')
            ->leftJoin('assignment_submissions as sub', function ($join) {
                $join->on('sub.assignment_id', '=', 'a.id')->on('sub.student_id', '=', 'u.id');
            })
            ->where('a.id', $assignment->id);
        $this->constrainAssignmentTargets($studentRowsQuery, 'a', 'u');
        if ($submissionFilter === 'submitted') {
            $studentRowsQuery->whereNotNull('sub.id');
        } elseif ($submissionFilter === 'missing') {
            $studentRowsQuery->whereNull('sub.id');
        } elseif ($submissionFilter === 'late') {
            $studentRowsQuery->whereNotNull('sub.id')->whereColumn('sub.submitted_at', '>', 'a.due_at');
        } elseif ($submissionFilter === 'pending_review') {
            $studentRowsQuery->where('sub.status', 'submitted');
        } elseif ($submissionFilter === 'graded') {
            $studentRowsQuery->whereIn('sub.status', ['accepted', 'revision', 'rejected']);
        } elseif ($submissionFilter === 'revision') {
            $studentRowsQuery->where('sub.status', 'revision');
        }
        $studentRows = $studentRowsQuery
            ->select('u.id as student_id', 'u.full_name as student_name', 'u.identifier as student_identifier',
                'sub.id as submission_id', 'sub.answer_text', 'sub.stored_file_name', 'sub.original_file_name',
                'sub.submitted_at', 'sub.status as submission_status', 'sub.score', 'sub.graded_at', 'sub.review_reason')
            ->selectSub(DB::table('assignment_submission_versions as versions')
                ->selectRaw('COUNT(*)')->whereColumn('versions.assignment_id', 'a.id')
                ->whereColumn('versions.student_id', 'u.id'), 'resubmission_count')
            ->orderBy('u.full_name')->paginate(20)->withQueryString();
        $answersBySubmission = collect();
        $submissionIds = $studentRows->getCollection()->pluck('submission_id')->filter()->all();
        if ($submissionIds && DB::getSchemaBuilder()->hasTable('assignment_submission_answers')) {
            $answersBySubmission = DB::table('assignment_submission_answers as sa')
                ->join('assignment_questions as q', 'q.id', '=', 'sa.question_id')
                ->leftJoin('assignment_question_options as qo', 'qo.id', '=', 'sa.option_id')
                ->whereIn('sa.submission_id', $submissionIds)
                ->select('sa.submission_id', 'q.type', 'q.prompt', 'q.points', 'sa.answer_text',
                    'sa.is_correct', 'sa.score', 'qo.option_key', 'qo.option_text')
                ->orderBy('q.order_no')->get()->groupBy('submission_id');
        }
        return view('teacher.assignment-show', compact('assignment','questions','qOptions','recipients','submissionCount','targetCount','studentRows','submissionFilter','answersBySubmission'));
    }

    public function editAssignment(Request $request, $id)
    {
        $assignment = DB::table('assignments as a')->where('a.id',(int)$id)->where('a.teacher_id',$request->user()->id)->first();
        if (!$assignment) return redirect('/teacher/assignments')->with('flash',['type'=>'danger','message'=>'Tugas tidak ditemukan.']);
        $questions = DB::table('assignment_questions')->where('assignment_id',$assignment->id)->orderBy('order_no')->get();
        $qIds = $questions->pluck('id')->all();
        $qOptions = !empty($qIds) ? DB::table('assignment_question_options')->whereIn('question_id',$qIds)->orderBy('order_no')->get()->groupBy('question_id') : collect();
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        $recipientStudents = DB::table('assignment_recipients as ar')->join('users as u','u.id','=','ar.student_id')
            ->where('ar.assignment_id',$assignment->id)->whereNotNull('ar.student_id')->pluck('u.identifier')->implode(', ');
        $hasSubmissions = DB::table('assignment_submissions')->where('assignment_id',$assignment->id)->exists();
        return view('teacher.assignment-edit', compact('assignment','questions','qOptions','options','recipientStudents','hasSubmissions'));
    }

    public function updateAssignment(Request $request, $id)
    {
        $assignment = DB::table('assignments')->where('id',(int)$id)->where('teacher_id',$request->user()->id)->first();
        if (!$assignment) return redirect('/teacher/assignments')->with('flash',['type'=>'danger','message'=>'Tugas tidak ditemukan.']);
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'kind' => ['nullable', 'in:harian,pr,tugas'],
            'due_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'publish_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'max_score' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'allow_resubmit' => ['nullable', 'boolean'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'publish_action' => ['nullable', 'in:draft,publish,schedule'],
            'confirm_schedule_warning' => ['nullable','boolean'],
            'questions' => ['nullable', 'array'],
        ]);
        $due = str_replace('T',' ',$data['due_at']).':00';
        $startsAt = !empty($data['starts_at']) ? str_replace('T',' ',$data['starts_at']).':00' : null;
        $publishAt = !empty($data['publish_at']) ? str_replace('T',' ',$data['publish_at']).':00' : null;
        $publishAction = $data['publish_action'] ?? (($assignment->is_published ?? 0) ? 'publish' : 'draft');
        $isPublished = $publishAction === 'publish' ? 1 : 0;
        $status = $publishAction === 'schedule' ? 'scheduled' : ($publishAction === 'publish' ? 'published' : 'draft');
        $kind = $data['kind'] ?? ($assignment->kind ?? 'tugas');

        $warn = $this->scheduleWarning([['teacher_id'=>$request->user()->id,'class_id'=>$assignment->class_id,'subject_id'=>$assignment->subject_id]], $kind, $data['due_at'], $request->boolean('confirm_schedule_warning'));
        if ($warn) return back()->withInput()->with('flash',['type'=>'warning','message'=>$warn]);

        $hasSubmissions = DB::table('assignment_submissions')->where('assignment_id',$assignment->id)->exists();
        $questionsInput = (array) $request->input('questions', []);
        $builtQuestions = [];
        $totalPoints = 0.0;
        foreach ($questionsInput as $qi => $q) {
            $qType = in_array(($q['type'] ?? ''), ['mcq','essay'], true) ? $q['type'] : null;
            $prompt = trim((string)($q['prompt'] ?? ''));
            if (!$qType || $prompt === '') continue;
            $points = (float)($q['points'] ?? 1); if ($points <= 0) $points = 1;
            $rubric = trim((string)($q['rubric'] ?? ''));
            $options = [];
            if ($qType === 'mcq') {
                $letters = range('A','Z'); $oi=0;
                foreach ((array)($q['options'] ?? []) as $opt) {
                    $text = trim((string)($opt['text'] ?? '')); if ($text === '') continue;
                    $options[] = ['option_key'=>$letters[$oi] ?? (string)($oi+1), 'option_text'=>$text, 'is_correct'=>!empty($opt['is_correct'])?1:0, 'order_no'=>$oi+1]; $oi++;
                }
                if (count($options) < 2) return back()->withInput()->with('flash',['type'=>'danger','message'=>'Soal pilihan ganda harus memiliki minimal 2 opsi jawaban.']);
            }
            $builtQuestions[] = ['type'=>$qType,'prompt'=>$prompt,'rubric'=>$rubric!==''?$rubric:null,'points'=>$points,'options'=>$options];
            $totalPoints += $points;
        }
        $maxScore = isset($data['max_score']) && $data['max_score'] !== null ? (float)$data['max_score'] : ($totalPoints > 0 ? $totalPoints : (float)$assignment->max_score);

        DB::transaction(function () use ($request, $assignment, $data, $kind, $due, $startsAt, $publishAt, $status, $isPublished, $maxScore, $builtQuestions, $hasSubmissions) {
            DB::table('assignments')->where('id',$assignment->id)->update([
                'title'=>$data['title'], 'description'=>$data['description'] ?? null, 'kind'=>$kind,
                'due_at'=>$due, 'starts_at'=>$startsAt, 'publish_at'=>$publishAt,
                'published_at'=>$isPublished ? ($assignment->published_at ?? now()) : $assignment->published_at,
                'is_published'=>$isPublished, 'status'=>$status,
                'max_score'=>$maxScore,
                'allow_resubmit'=>$request->boolean('allow_resubmit')?1:0,
                'shuffle_questions'=>$request->boolean('shuffle_questions')?1:0,
                'shuffle_options'=>$request->boolean('shuffle_options')?1:0,
                'updated_at'=>now(),
            ]);

            if ($request->has('questions') && !$hasSubmissions) {
                $oldQIds = DB::table('assignment_questions')->where('assignment_id',$assignment->id)->pluck('id');
                if ($oldQIds->isNotEmpty()) {
                    DB::table('assignment_question_options')->whereIn('question_id',$oldQIds)->delete();
                    DB::table('assignment_questions')->whereIn('id',$oldQIds)->delete();
                }
                $order=1;
                foreach ($builtQuestions as $q) {
                    $qid = DB::table('assignment_questions')->insertGetId([
                        'assignment_id'=>$assignment->id,'type'=>$q['type'],'prompt'=>$q['prompt'],'rubric'=>$q['rubric'],
                        'points'=>$q['points'],'order_no'=>$order,'image_path'=>null,'created_at'=>now(),'updated_at'=>now()
                    ]);
                    foreach ($q['options'] as $opt) {
                        DB::table('assignment_question_options')->insert([
                            'question_id'=>$qid,'option_key'=>$opt['option_key'],'option_text'=>$opt['option_text'],
                            'is_correct'=>$opt['is_correct'],'order_no'=>$opt['order_no'],'created_at'=>now(),'updated_at'=>now()
                        ]);
                    }
                    $order++;
                }
            }
            Audit::log($request,'teacher.assignment_updated','assignment',$assignment->id,['questions'=>count($builtQuestions)]);
        });

        return redirect('/teacher/assignments/'.$assignment->id)->with('flash',['type'=>'success','message'=>'Tugas berhasil diperbarui.']);
    }

    public function importAssignment(Request $request)
    {
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        $ocrRuns = DB::table('assignment_job_runs')
            ->where('job_type', 'ocr_import')->where('actor_id', $request->user()->id)
            ->orderByDesc('id')->limit(20)->get();
        $ocrBulkEnabled = \App\Support\Settings::bool('ocr_bulk_enabled', true);
        $highlightRun = (int) $request->input('run', 0);
        return view('teacher.assignment-import', compact('options', 'ocrRuns', 'ocrBulkEnabled', 'highlightRun'));
    }

    public function bulkImportAssignment(Request $request)
    {
        if (! \App\Support\Settings::bool('ocr_bulk_enabled', true)) {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Fitur OCR massal (bulk) sedang dimatikan oleh Super Admin. Gunakan import satu file.']);
        }
        $request->validate([
            'documents' => ['required', 'array', 'min:1', 'max:20'],
            'documents.*' => ['file', 'max:10240'],
        ]);
        $queued = 0;
        $skipped = 0;
        foreach ($request->file('documents', []) as $file) {
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $storedName = \Illuminate\Support\Str::uuid()->toString() . '.' . $ext;
            $rel = 'assignment-imports/' . $storedName;
            $file->storeAs('assignment-imports', $storedName, 'uploads');
            $claim = \App\Jobs\OcrImportJob::dispatchUnique($rel, $originalName, (int) $request->user()->id);
            if ($claim['created']) {
                $queued++;
            } else {
                $skipped++;
            }
        }
        Audit::log($request, 'teacher.ocr_bulk_queued', 'assignment_job_run', null, ['queued' => $queued, 'skipped_duplicate' => $skipped]);
        return redirect('/teacher/assignments/import')->with('flash', [
            'type' => 'success',
            'message' => "{$queued} dokumen dimasukkan ke antrean OCR massal" . ($skipped > 0 ? ", {$skipped} dilewati (duplikat yang masih berjalan)" : '') . '. Pantau statusnya di daftar bawah; Anda akan menerima notifikasi saat selesai.',
        ]);
    }

    public function previewImportAssignment(Request $request)
    {
        $request->validate([
            'document' => ['nullable', 'file', 'max:10240'],
            'raw_text' => ['nullable', 'string', 'max:200000'],
            'run_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $text = trim((string)$request->input('raw_text', ''));
        $warning = null;
        $originalName = null;
        $storedName = null;
        if ($request->filled('run_id')) {
            $run = DB::table('assignment_job_runs')->where('id', (int) $request->input('run_id'))
                ->where('job_type', 'ocr_import')->where('actor_id', $request->user()->id)->first();
            $result = $run ? (json_decode((string) ($run->result ?? ''), true) ?: []) : [];
            if ($run && $run->status === 'succeeded' && ! empty($result['text_path'])) {
                $disk = \Illuminate\Support\Facades\Storage::disk('uploads');
                if ($disk->exists($result['text_path'])) {
                    $text = trim((string) $disk->get($result['text_path']));
                    $originalName = $result['original_name'] ?? 'Hasil OCR';
                    $warning = 'Teks dari OCR massal (job #' . $run->id . '). Periksa kembali sebelum menyimpan.';
                }
            }
            if ($text === '') {
                return redirect('/teacher/assignments/import')->with('flash', ['type' => 'warning', 'message' => 'Hasil OCR untuk pekerjaan ini belum tersedia/gagal. Lihat status antrean di bawah.']);
            }
        }
        $storedName = null;
        $file = $request->file('document');
        if ($file) {
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $storedName = \Illuminate\Support\Str::uuid()->toString() . '.' . $ext;
            $file->storeAs('assignment-imports', $storedName, 'uploads');
            $extracted = \App\Support\AssignmentImport::extractText(\Illuminate\Support\Facades\Storage::disk('uploads')->path('assignment-imports/'.$storedName), $originalName, $file->getMimeType());
            if ($text === '') $text = $extracted['text'] ?? '';
            if ($warning === null) $warning = $extracted['warning'] ?? null;
        }
        if ($text === '') {
            return back()->with('flash', ['type'=>'warning','message'=>($warning ?: 'Tidak ada teks yang bisa dibaca. Tempel teks soal secara manual.')])->withInput();
        }
        $questions = \App\Support\AssignmentImport::parseQuestions($text);
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        $prefill = [
            'title' => old('title', $originalName ? pathinfo($originalName, PATHINFO_FILENAME) : 'Tugas Import'),
            'kind' => old('kind','tugas'),
            'assignment_type' => old('assignment_type','mixed'),
        ];
        return view('teacher.assignment-import-preview', compact('options','questions','text','warning','originalName','storedName','prefill'));
    }

    public function regradeAssignment(Request $request, $id)
    {
        $assignment = DB::table('assignments')->where('id', (int) $id)->where('teacher_id', $request->user()->id)->first();
        if (! $assignment) {
            return redirect('/teacher/assignments')->with('flash', ['type' => 'danger', 'message' => 'Tugas tidak ditemukan.']);
        }
        $questions = DB::table('assignment_questions')->where('assignment_id', $assignment->id)->orderBy('order_no')->get();
        $qIds = $questions->pluck('id')->all();
        $options = ! empty($qIds) ? DB::table('assignment_question_options')->whereIn('question_id', $qIds)->orderBy('order_no')->get()->groupBy('question_id') : collect();
        $submissionCount = DB::table('assignment_submissions')->where('assignment_id', $assignment->id)->count();
        $hasRecommendations = Schema::hasColumn('assignment_submission_answers', 'recommended_score');
        return view('teacher.assignment-regrade', compact('assignment', 'questions', 'options', 'submissionCount', 'hasRecommendations'));
    }

    public function applyRegrade(Request $request, $id)
    {
        $assignment = DB::table('assignments')->where('id', (int) $id)->where('teacher_id', $request->user()->id)->first();
        if (! $assignment) {
            return redirect('/teacher/assignments')->with('flash', ['type' => 'danger', 'message' => 'Tugas tidak ditemukan.']);
        }
        $request->validate(['key_csv' => ['nullable', 'file', 'max:2048']]);

        $questions = DB::table('assignment_questions')->where('assignment_id', $assignment->id)->orderBy('order_no')->get();
        $mcqQuestions = $questions->where('type', 'mcq');
        $essayQuestions = $questions->where('type', 'essay');

        // 1) Tentukan kunci dari form (key[question_id]=option_id) atau CSV (nomor urut, huruf kunci)
        $keyByQuestion = [];
        $formKeys = (array) $request->input('key', []);
        foreach ($formKeys as $qid => $oid) {
            if ($oid !== null && $oid !== '') {
                $keyByQuestion[(int) $qid] = (int) $oid;
            }
        }
        if ($request->hasFile('key_csv')) {
            $lines = array_filter(array_map('trim', file($request->file('key_csv')->getRealPath())));
            foreach ($lines as $line) {
                if (preg_match('/^\s*(\d+)\s*[,;\t]\s*([A-Za-z])\s*$/', $line, $m)) {
                    $q = $questions->get((int) $m[1] - 1);
                    if ($q && $q->type === 'mcq') {
                        $opt = DB::table('assignment_question_options')->where('question_id', $q->id)->where('option_key', strtoupper($m[2]))->first();
                        if ($opt) {
                            $keyByQuestion[(int) $q->id] = (int) $opt->id;
                        }
                    }
                }
            }
        }

        $dispatched = \App\Jobs\RegradeAssignmentJob::dispatchUnique((int) $assignment->id, $keyByQuestion, (int) $request->user()->id);
        if (! $dispatched) {
            return redirect('/teacher/assignments/' . $assignment->id . '/regrade')->with('flash', ['type' => 'warning', 'message' => 'Regrade yang sama sedang diproses/terantre. Pekerjaan ganda dicegah.']);
        }
        $run = DB::table('assignment_job_runs')->where('dedupe_key', 'regrade:' . $assignment->id . ':' . substr(md5(json_encode($keyByQuestion)), 0, 10))->first();
        $result = ($run && $run->result) ? (json_decode($run->result, true) ?: []) : [];
        $updatedMcq = (int) ($result['updatedMcq'] ?? 0);
        $updatedEssay = (int) ($result['updatedEssay'] ?? 0);
        $skippedReviewed = (int) ($result['skippedReviewed'] ?? 0);

        $msg = ($run && in_array($run->status, ['queued', 'processing'], true))
            ? 'Regrade dimasukkan ke antrean (status: ' . $run->status . '). Pantau hasil pada halaman Pemeriksaan atau tabel assignment_job_runs.'
            : "Regrade selesai: {$updatedMcq} jawaban PG dihitung ulang, {$updatedEssay} rekomendasi esai dibuat.";
        if ($skippedReviewed > 0) {
            $msg .= " {$skippedReviewed} jawaban pada pengumpulan yang sudah direview hanya mendapat rekomendasi (skor akhir tidak diubah).";
        }
        return redirect('/teacher/assignments/' . $assignment->id . '/regrade')->with('flash', ['type' => 'success', 'message' => $msg]);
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

    public function attendanceApprovals(Request $request)
    {
        $sessions = DB::table('attendance_sessions as s')
            ->join('classes as c', 'c.id', '=', 's.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as sub', 'sub.id', '=', 's.subject_id')
            ->leftJoin('users as submitter', 'submitter.id', '=', 's.submitted_by')
            ->where('s.teacher_id', $request->user()->id)
            ->where('s.confirmation_status', 'pending')
            ->select('s.*', 'c.name as class_name', 'l.code as level_code', 'sub.name as subject_name', 'submitter.full_name as submitter_name')
            ->orderByDesc('s.attendance_date')->orderByDesc('s.id')->limit(100)->get();
        return view('teacher.attendance-approvals', compact('sessions') + [
            'sigCity' => DocSign::schoolCity(),
        ]);
    }


    public function approveAttendance(Request $request, $sessionId)
    {
        $session = DB::table('attendance_sessions')->where('id', (int)$sessionId)->where('teacher_id', $request->user()->id)->first();
        if (!$session) abort(404);
        DB::transaction(function () use ($session, $request) {
            DB::table('attendance_sessions')->where('id', $session->id)->update([
                'confirmation_status' => 'confirmed',
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
            ]);
            DB::table('attendance_records')->where('session_id', $session->id)->update(['approval_status' => 'confirmed']);
        });
        if ($session->submitted_by) {
            Notify::send((int)$session->submitted_by, 'Absensi disetujui', 'Pengajuan absensi tanggal '.$session->attendance_date.' telah disetujui guru.', '/student/class-attendance', 'attendance_approved', ['session_id'=>$session->id]);
        }
        Audit::log($request, 'teacher.attendance_approved', 'attendance_session', $session->id, ['classId'=>$session->class_id]);
        return back()->with('flash', ['type'=>'success','message'=>'Absensi disetujui dan sekarang masuk laporan.']);
    }

    public function rejectAttendance(Request $request, $sessionId)
    {
        $session = DB::table('attendance_sessions')->where('id', (int)$sessionId)->where('teacher_id', $request->user()->id)->first();
        if (!$session) abort(404);
        DB::transaction(function () use ($session) {
            DB::table('attendance_sessions')->where('id', $session->id)->update([
                'confirmation_status' => 'rejected',
                'confirmed_by' => null,
                'confirmed_at' => null,
            ]);
            DB::table('attendance_records')->where('session_id', $session->id)->update(['approval_status' => 'rejected']);
        });
        if ($session->submitted_by) {
            Notify::send((int)$session->submitted_by, 'Absensi perlu perbaikan', 'Pengajuan absensi tanggal '.$session->attendance_date.' ditolak/perlu perbaikan. Silakan periksa dan kirim ulang.', '/student/class-attendance', 'attendance_rejected', ['session_id'=>$session->id]);
        }
        Audit::log($request, 'teacher.attendance_rejected', 'attendance_session', $session->id, ['classId'=>$session->class_id]);
        return back()->with('flash', ['type'=>'warning','message'=>'Absensi ditolak/dikembalikan untuk perbaikan.']);
    }

    // ==================== TANDA TANGAN (TTD) GURU ====================

    /** Simpan TTD per pengguna (canvas base64 atau unggah gambar). */
    public function saveSignature(Request $request)
    {
        $user = $request->user();
        $dir = storage_path('app/signatures');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $binary = null;
        $file = $request->file('signature_file');
        if ($file && $file->isValid()) {
            if ($file->getSize() > 3 * 1024 * 1024) {
                return back()->with('flash', ['type' => 'danger', 'message' => 'Ukuran gambar TTD maksimal 3 MB.']);
            }
            $binary = file_get_contents($file->getRealPath());
        } else {
            $dataUrl = (string) $request->input('signature_data', '');
            if ($dataUrl !== '' && preg_match('#^data:image/(png|jpe?g|webp);base64,#i', $dataUrl)) {
                $binary = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
                if ($binary === false) {
                    $binary = null;
                }
            }
        }

        if ($binary === null || strlen($binary) === 0) {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Tanda tangan belum diisi. Gambar dahulu pada kanvas atau unggah gambar TTD.']);
        }
        if (strlen($binary) > 6 * 1024 * 1024) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Ukuran TTD terlalu besar (maksimal 6 MB).']);
        }

        $info = @getimagesizefromstring($binary);
        if ($info === false) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Berkas bukan gambar yang valid (PNG/JPG/WEBP).']);
        }
        $extMap = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $ext = $extMap[$info[2]] ?? null;
        if (! $ext) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Format gambar harus PNG, JPG, atau WEBP.']);
        }

        // Ganti berkas lama agar tidak menumpuk
        foreach (glob($dir . '/user_' . (int) $user->id . '.*') ?: [] as $old) {
            @unlink($old);
        }
        file_put_contents($dir . '/user_' . (int) $user->id . '.' . $ext, $binary);

        Audit::log($request, 'teacher.signature_saved', 'user', $user->id, []);
        return back()->with('flash', ['type' => 'success', 'message' => 'Tanda tangan tersimpan dan akan dipakai pada cetak/ekspor absensi.']);
    }

    /** Menyajikan berkas TTD pengguna yang sedang login. */
    public function signatureImage(Request $request)
    {
        $path = DocSign::signatureFile((int) $request->user()->id);
        if (! $path) {
            abort(404, 'Tanda tangan belum diatur.');
        }
        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'image/png',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // ==================== CETAK / EKSPOR ABSENSI ====================

    /** Siapkan data bersama untuk cetak, PDF, dan ekspor Excel. */
    private function approvalPrintData(Request $request, int $sessionId): array
    {
        $session = DB::table('attendance_sessions as s')
            ->join('classes as c', 'c.id', '=', 's.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as sub', 'sub.id', '=', 's.subject_id')
            ->leftJoin('users as submitter', 'submitter.id', '=', 's.submitted_by')
            ->where('s.id', $sessionId)
            ->where('s.teacher_id', $request->user()->id)
            ->select('s.*', 'c.name as class_name', 'l.code as level_code', 'sub.name as subject_name', 'submitter.full_name as submitter_name')
            ->first();
        if (! $session) {
            abort(404);
        }

        $records = DB::table('attendance_records as ar')
            ->join('users as u', 'u.id', '=', 'ar.student_id')
            ->where('ar.session_id', $session->id)
            ->select('ar.*', 'u.full_name', 'u.identifier')
            ->orderBy('u.full_name')
            ->get();

        // Penandatangan: guru yang menyetujui; bila belum, pakai guru yang login
        $approver = $session->confirmed_by
            ? DB::table('users')->where('id', $session->confirmed_by)->first()
            : $request->user();

        // Kota dari alamat sekolah (Pengaturan Sekolah -> Lokasi)
        $school = DB::table('sekolah')->where('is_active', 1)->orderBy('id')->first()
            ?: DB::table('sekolah')->orderBy('id')->first();

        return [
            'session' => $session,
            'records' => $records,
            'approver' => $approver,
            'city' => trim((string) ($school->lokasi ?? '')) ?: '-',
            'dateLabel' => DocSign::indonesianDate(now()),
            'signature' => DocSign::signatureDataUri($approver ? (int) $approver->id : null),
            'nipLabel' => DocSign::nipOf($approver),
        ];
    }



    /** Halaman cetak absensi (bisa disimpan sebagai PDF lewat dialog cetak browser). */
    public function attendanceApprovalPrint(Request $request, $sessionId)
    {
        $data = $this->approvalPrintData($request, (int) $sessionId);
        $data['standalone'] = true;
        $data['forPdf'] = false;
        return view('teacher.attendance-approval-print', $data);
    }

    /** Unduh PDF absensi lengkap dengan blok TTD. */
    public function attendanceApprovalPdf(Request $request, $sessionId)
    {
        $data = $this->approvalPrintData($request, (int) $sessionId);
        $data['standalone'] = false;
        $data['forPdf'] = true;
        $pdf = Pdf::loadView('teacher.attendance-approval-print', $data)->setPaper('a4', 'portrait');
        $name = 'Absensi_' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $data['session']->class_name) . '_' . $data['session']->attendance_date . '.pdf';
        return $pdf->download($name);
    }

    /** Ekspor Excel (.xls) absensi lengkap dengan blok TTD. */
    public function attendanceApprovalExport(Request $request, $sessionId)
    {
        $data = $this->approvalPrintData($request, (int) $sessionId);
        $data['standalone'] = false;
        $data['forPdf'] = false;

        // Excel membaca gambar dari path berkas lokal (file:///), bukan data URI.
        $data['signatureExcel'] = null;
        $approverId = $data['approver'] ? (int) $data['approver']->id : null;
        $sigFile = $approverId ? DocSign::signatureFile($approverId) : null;
        if ($sigFile) {
            $data['signatureExcel'] = 'file:///' . str_replace('\\', '/', $sigFile);
        }

        $html = view('teacher.attendance-approval-export', $data)->render();
        $name = 'Absensi_' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $data['session']->class_name) . '_' . $data['session']->attendance_date . '.xls';
        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Pragma' => 'public',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function attendanceApprovalDetail(Request $request, $sessionId)
    {
        $session = DB::table('attendance_sessions as s')
            ->join('classes as c','c.id','=','s.class_id')
            ->join('levels as l','l.id','=','c.level_id')
            ->join('subjects as sub','sub.id','=','s.subject_id')
            ->leftJoin('users as submitter','submitter.id','=','s.submitted_by')
            ->where('s.id',(int)$sessionId)->where('s.teacher_id',$request->user()->id)
            ->select('s.*','c.name as class_name','l.code as level_code','sub.name as subject_name','submitter.full_name as submitter_name')
            ->first();
        if (!$session) abort(404);
        $records = DB::table('attendance_records as ar')
            ->join('users as u','u.id','=','ar.student_id')
            ->where('ar.session_id', $session->id)
            ->select('ar.*','u.full_name','u.identifier')
            ->orderBy('u.full_name')->get();
        return view('teacher.attendance-approval-detail', compact('session','records') + [
            'sigCity' => DocSign::schoolCity(),
            'signatureReady' => DocSign::signatureFile((int) $request->user()->id) !== null,
        ]);
    }

    public function approveAttendanceRecord(Request $request, $sessionId, $recordId)
    {
        $session = DB::table('attendance_sessions')->where('id',(int)$sessionId)->where('teacher_id',$request->user()->id)->first();
        if (!$session) abort(404);
        $record = DB::table('attendance_records')->where('id',(int)$recordId)->where('session_id',$session->id)->first();
        if (!$record) abort(404);
        DB::table('attendance_records')->where('id',$record->id)->update(['approval_status'=>'confirmed']);
        $this->syncSessionConfirmation($session->id, $request->user()->id);
        Audit::log($request,'teacher.attendance_record_approved','attendance_record',$record->id,['sessionId'=>$session->id]);
        return back()->with('flash',['type'=>'success','message'=>'Absensi siswa disetujui.']);
    }

    public function rejectAttendanceRecord(Request $request, $sessionId, $recordId)
    {
        $session = DB::table('attendance_sessions')->where('id',(int)$sessionId)->where('teacher_id',$request->user()->id)->first();
        if (!$session) abort(404);
        $record = DB::table('attendance_records')->where('id',(int)$recordId)->where('session_id',$session->id)->first();
        if (!$record) abort(404);
        DB::table('attendance_records')->where('id',$record->id)->update(['approval_status'=>'rejected']);
        $this->syncSessionConfirmation($session->id, $request->user()->id);
        Audit::log($request,'teacher.attendance_record_rejected','attendance_record',$record->id,['sessionId'=>$session->id]);
        return back()->with('flash',['type'=>'warning','message'=>'Absensi siswa ditolak.']);
    }

    private function syncSessionConfirmation(int $sessionId, int $actorId): void
    {
        $counts = DB::table('attendance_records')->where('session_id',$sessionId)
            ->selectRaw("SUM(CASE WHEN approval_status='pending' THEN 1 ELSE 0 END) as pending_count")
            ->selectRaw("SUM(CASE WHEN approval_status='rejected' THEN 1 ELSE 0 END) as rejected_count")
            ->selectRaw("SUM(CASE WHEN approval_status='confirmed' THEN 1 ELSE 0 END) as confirmed_count")
            ->first();
        $status = 'pending';
        if (($counts->pending_count ?? 0) == 0 && ($counts->rejected_count ?? 0) > 0 && ($counts->confirmed_count ?? 0) == 0) $status = 'rejected';
        if (($counts->pending_count ?? 0) == 0 && ($counts->confirmed_count ?? 0) > 0 && ($counts->rejected_count ?? 0) == 0) $status = 'confirmed';
        if (($counts->pending_count ?? 0) == 0 && ($counts->confirmed_count ?? 0) > 0 && ($counts->rejected_count ?? 0) > 0) $status = 'confirmed'; // sebagian disetujui
        DB::table('attendance_sessions')->where('id',$sessionId)->update([
            'confirmation_status'=>$status,
            'confirmed_by'=> $status === 'pending' ? null : $actorId,
            'confirmed_at'=> $status === 'pending' ? null : now(),
        ]);
    }
    public function gradebook(Request $request)
    {
        $teacherId = $request->user()->id;
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $teacherId)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();

        $classId = (int) $request->input('class_id', 0);
        $subjectId = (int) $request->input('subject_id', 0);
        $assignmentParam = (string) $request->input('assignment', '');
        if ($assignmentParam && str_contains($assignmentParam, '|')) {
            [$classId, $subjectId] = array_map('intval', explode('|', $assignmentParam, 2));
        }

        $students = collect();
        if ($classId && $subjectId && $this->assignedToTeacher($teacherId, $classId, $subjectId)) {
            $students = DB::table('users as u')
                ->where('u.role', 'student')->where('u.class_id', $classId)->where('u.status', 'active')
                ->select('u.id', 'u.identifier', 'u.full_name')
                ->selectSub(function ($q) use ($classId, $subjectId) {
                    $q->from('grades')->whereColumn('grades.student_id', 'u.id')
                        ->where('grades.class_id', $classId)->where('grades.subject_id', $subjectId)
                        ->selectRaw('ROUND(AVG(score),2)');
                }, 'average_score')
                ->orderBy('u.full_name')->get();
        } else {
            $classId = 0; $subjectId = 0;
        }

        return view('teacher.gradebook', compact('options', 'students', 'classId', 'subjectId'));
    }

    public function storeGrades(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'min:1'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'grade_type' => ['required', 'in:daily,task,quiz,midterm,final,practice,project'],
            'title' => ['required', 'string', 'max:160'],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'recorded_at' => ['required', 'date'],
            'score' => ['nullable', 'array'],
        ]);
        $classId = (int) $data['class_id'];
        $subjectId = (int) $data['subject_id'];
        $teacherId = $request->user()->id;
        if (! $this->assignedToTeacher($teacherId, $classId, $subjectId)) {
            abort(403, 'Kelas atau mata pelajaran ini tidak ditugaskan kepada akun Anda.');
        }
        $scores = (array) $request->input('score', []);
        $saved = 0; $inserted = 0; $updated = 0;
        DB::transaction(function () use ($scores, $classId, $subjectId, $teacherId, $data, &$saved, &$inserted, &$updated) {
            foreach ($scores as $key => $value) {
                if ($value === null || $value === '') continue;
                if (!preg_match('/^id_(\d+)$/', (string)$key, $m)) continue;
                $studentId = (int) $m[1];
                $score = (float) $value;
                if ($score < 0 || $score > (float)$data['max_score']) continue;
                $exists = DB::table('grades')->where([
                    'class_id'=>$classId,'subject_id'=>$subjectId,'student_id'=>$studentId,
                    'teacher_id'=>$teacherId,'grade_type'=>$data['grade_type'],'title'=>$data['title'],
                    'recorded_at'=>$data['recorded_at'],
                ])->first();
                $payload = [
                    'class_id'=>$classId,'subject_id'=>$subjectId,'student_id'=>$studentId,'teacher_id'=>$teacherId,
                    'grade_type'=>$data['grade_type'],'title'=>$data['title'],'score'=>$score,
                    'max_score'=>$data['max_score'],'recorded_at'=>$data['recorded_at'],'note'=>null,
                ];
                if ($exists) { DB::table('grades')->where('id',$exists->id)->update($payload); $updated++; }
                else { $payload['created_at']=now(); DB::table('grades')->insert($payload); $inserted++; }
                $saved++;
            }
        });
        Audit::log($request, 'teacher.grades_recorded', 'grade', null, ['classId' => $classId, 'subjectId' => $subjectId, 'count' => $saved, 'inserted' => $inserted, 'updated' => $updated, 'title' => $data['title']]);
        return redirect("/teacher/gradebook?class_id={$classId}&subject_id={$subjectId}")
            ->with('flash', ['type' => 'success', 'message' => "{$saved} nilai berhasil disimpan."]);
    }

    public function submissions(Request $request)
    {
        $filters = $request->validate([
            'assignment_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $submissionsQuery = DB::table('assignment_submissions as sub')
            ->join('assignments as a', 'a.id', '=', 'sub.assignment_id')
            ->join('users as u', 'u.id', '=', 'sub.student_id')
            ->join('classes as c', 'c.id', '=', 'a.class_id')
            ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'a.subject_id')
            ->where('a.teacher_id', $request->user()->id)
            ->select('sub.*', 'a.title as assignment_title', 'a.max_score', 'a.allow_resubmit', 'u.full_name as student_name',
                'u.identifier as student_number', 'c.name as class_name', 'l.code as level_code', 's.name as subject_name')
            ->selectRaw('EXISTS(SELECT 1 FROM notifications n WHERE n.user_id = sub.student_id AND n.type = \'assignment_reviewed\' AND CAST(JSON_UNQUOTE(JSON_EXTRACT(n.data, \'$.submission_id\')) AS UNSIGNED) = sub.id) as notif_sent')
            ->orderByDesc('sub.submitted_at');
        if (!empty($filters['assignment_id'])) {
            $submissionsQuery->where('a.id', $filters['assignment_id']);
        }
        $submissions = $submissionsQuery->paginate(20)->withQueryString();

        $submissionIds = $submissions->pluck('id')->all();
        $similarityBySubmission = collect();
        if (!empty($submissionIds) && DB::getSchemaBuilder()->hasTable('assignment_similarity_checks')) {
            $similarityBySubmission = DB::table('assignment_similarity_checks')
                ->whereIn('submission_id', $submissionIds)
                ->selectRaw('submission_id, MAX(similarity_percent) as max_percent, SUM(CASE WHEN is_flagged=1 THEN 1 ELSE 0 END) as flagged_count')
                ->groupBy('submission_id')->get()->keyBy('submission_id');
        }
        $assignmentIds = $submissions->pluck('assignment_id')->unique()->all();
        $questionsByAssignment = collect();
        $answersBySubmission = collect();
        if (!empty($assignmentIds) && DB::getSchemaBuilder()->hasTable('assignment_questions')) {
            $questionsByAssignment = DB::table('assignment_questions')->whereIn('assignment_id', $assignmentIds)->orderBy('order_no')->get()->groupBy('assignment_id');
        }
        if (!empty($submissionIds) && DB::getSchemaBuilder()->hasTable('assignment_submission_answers')) {
            $answersBySubmission = DB::table('assignment_submission_answers as sa')
                ->leftJoin('assignment_question_options as qo', 'qo.id', '=', 'sa.option_id')
                ->whereIn('sa.submission_id', $submissionIds)
                ->select('sa.*', 'qo.option_key', 'qo.option_text')
                ->get()->groupBy('submission_id');
        }
        return view('teacher.submissions', compact('submissions', 'questionsByAssignment', 'answersBySubmission', 'similarityBySubmission'));
    }

    public function gradeSubmission(Request $request, $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:accepted,revision,rejected'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:5000'],
            'review_reason' => ['nullable', 'string', 'max:5000'],
        ]);
        $row = DB::table('assignment_submissions as sub')
            ->join('assignments as a', 'a.id', '=', 'sub.assignment_id')
            ->join('users as stu', 'stu.id', '=', 'sub.student_id')
            ->join('classes as c', 'c.id', '=', 'a.class_id')
            ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'a.subject_id')
            ->where('sub.id', (int) $id)->where('a.teacher_id', $request->user()->id)
            ->select('sub.id', 'sub.student_id', 'sub.status as old_status', 'a.id as assignment_id', 'a.max_score', 'a.title as assignment_title', 'a.allow_resubmit',
                'stu.full_name as student_name', 'c.name as class_name', 'l.code as level_code', 's.name as subject_name')
            ->first();
        if (! $row) {
            return redirect('/teacher/submissions')->with('flash', ['type' => 'danger', 'message' => 'Pengumpulan tidak ditemukan atau bukan dari tugas Anda.']);
        }
        $reviewUrl = '/teacher/submissions?assignment_id='.(int) $row->assignment_id.'&highlight='.(int) $row->id;
        $status = $data['status'];
        $score = array_key_exists('score', $data) && $data['score'] !== null && $data['score'] !== '' ? (float) $data['score'] : null;
        $reason = trim((string) ($data['review_reason'] ?? ''));
        $feedback = trim((string) ($data['feedback'] ?? ''));
        if (in_array($status, ['revision', 'rejected'], true) && $reason === '') {
            return redirect($reviewUrl)->with('flash', ['type' => 'danger', 'message' => 'Alasan revisi/penolakan wajib diisi.']);
        }
        if ($status === 'accepted' && $score !== null && $score > (float) $row->max_score) {
            return redirect($reviewUrl)->with('flash', ['type' => 'danger', 'message' => 'Nilai melebihi skor maksimal tugas (' . $row->max_score . ').']);
        }
        if ($status !== 'accepted') {
            $score = null;
        }
        $teacher = $request->user();
        DB::table('assignment_submissions')->where('id', $row->id)->update([
            'status' => $status,
            'score' => $score,
            'feedback' => $feedback !== '' ? $feedback : null,
            'review_reason' => in_array($status, ['revision', 'rejected'], true) ? $reason : null,
            'graded_by' => $teacher->id,
            'graded_at' => now(),
            'reviewed_at' => now(),
        ]);
        Audit::log($request, 'teacher.submission_reviewed', 'assignment_submission', $row->id, [
            'status' => $status, 'score' => $score, 'old_status' => $row->old_status,
        ]);

        $classLabel = trim(($row->level_code ? $row->level_code . ' ' : '') . $row->class_name);
        $teacherName = $teacher->full_name ?? 'Guru';
        $link = '/student/assignments/' . ((int) DB::table('assignment_submissions')->where('id', $row->id)->value('assignment_id')) . '/history';
        if ($status === 'accepted') {
            $cat = self::scoreCategory($score);
            $title = 'Hasil Pemeriksaan Tugas';
            $body = "Halo, " . $row->student_name . "!\n\nTugas mata pelajaran " . $row->subject_name . " yang kamu kumpulkan telah diperiksa.\n\n"
                . "Nama Siswa: " . $row->student_name . "\nMata Pelajaran: " . $row->subject_name . "\nNama Tugas: " . $row->assignment_title . "\nStatus: Diterima";
            if ($score !== null && $cat) {
                $body .= "\nNilai: " . rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.') . "\nKategori: " . $cat['label'] . " (" . $cat['color_name'] . ")\n\n" . $cat['message'];
            } else {
                $body .= "\n\nTugasmu sudah diterima oleh guru.";
            }
            if ($feedback !== '') { $body .= "\n\nCatatan Guru:\n" . $feedback; }
            $body .= "\n\nGuru: " . $teacherName;
        } elseif ($status === 'revision') {
            $title = 'Tugas Perlu Diperbaiki';
            $body = "Halo, " . $row->student_name . "!\n\nTugas mata pelajaran " . $row->subject_name . " yang kamu kumpulkan masih perlu diperbaiki.\n\n"
                . "Alasan atau bagian yang perlu diperbaiki:\n" . $reason;
            if ($feedback !== '') { $body .= "\n\nCatatan Guru:\n" . $feedback; }
            $body .= "\n\nJangan khawatir! Silakan perbaiki tugasmu sesuai arahan guru, kemudian kumpulkan kembali sebelum batas waktu yang ditentukan.\n\nGuru: " . $teacherName;
        } else {
            $title = 'Pemberitahuan Tugas Ditolak';
            $body = "Halo, " . $row->student_name . "!\n\nTugas mata pelajaran " . $row->subject_name . " yang kamu kumpulkan belum dapat diterima oleh guru.\n\n"
                . "Alasan Penolakan:\n" . $reason;
            if ($feedback !== '') { $body .= "\n\nCatatan Guru:\n" . $feedback; }
            $allowResubmit = (bool) ($row->allow_resubmit ?? true);
            $body .= $allowResubmit
                ? "\n\nJangan khawatir! Silakan perhatikan alasan penolakan dan arahan dari guru. Jika pengumpulan ulang diizinkan, kamu dapat memperbaiki tugas dan mengumpulkannya kembali sesuai ketentuan."
                : "\n\nSilakan perhatikan alasan penolakan dan arahan dari guru. Pengumpulan ulang untuk tugas ini tidak diizinkan.";
            $body .= "\n\nGuru: " . $teacherName;
        }

        $oldNotifs = DB::table('notifications')
            ->where('user_id', (int) $row->student_id)
            ->where('type', 'assignment_reviewed')
            ->where('data->submission_id', (int) $row->id)
            ->get(['id', 'title', 'body', 'data', 'read_at', 'created_at']);
        if ($oldNotifs->isNotEmpty()) {
            Audit::log($request, 'teacher.submission_review_notification_replaced', 'assignment_submission', $row->id, [
                'student_id' => (int) $row->student_id,
                'old_notification_ids' => $oldNotifs->pluck('id')->values()->all(),
                'old_notifications' => $oldNotifs->map(fn($n) => [
                    'id' => $n->id, 'title' => $n->title, 'body' => $n->body, 'data' => $n->data,
                    'read_at' => $n->read_at, 'created_at' => $n->created_at,
                ])->values()->all(),
            ]);
            DB::table('notifications')
                ->where('user_id', (int) $row->student_id)
                ->where('type', 'assignment_reviewed')
                ->where('data->submission_id', (int) $row->id)
                ->delete();
        }

        \App\Support\Notify::send((int) $row->student_id, $title, $body, $link, 'assignment_reviewed', [
            'submission_id' => $row->id,
            'status' => $status,
            'score' => $score,
        ]);

        $sentNotif = DB::table('notifications')
            ->where('user_id', (int) $row->student_id)
            ->where('type', 'assignment_reviewed')
            ->where('data->submission_id', (int) $row->id)
            ->orderByDesc('id')
            ->first(['id']);
        if (! $sentNotif) {
            Audit::log($request, 'teacher.submission_review_notification_failed', 'assignment_submission', $row->id, [
                'student_id' => (int) $row->student_id, 'status' => $status,
            ]);
            return redirect($reviewUrl)->with('flash', ['type' => 'danger', 'message' => 'Status tersimpan, tetapi notifikasi ke siswa gagal diverifikasi. Silakan coba kirim ulang.']);
        }
        Audit::log($request, 'teacher.submission_review_notification_sent', 'assignment_submission', $row->id, [
            'student_id' => (int) $row->student_id, 'notification_id' => $sentNotif->id, 'status' => $status,
            'replaced_old' => $oldNotifs->isNotEmpty(),
        ]);

        $msg = match($status) {
            'accepted' => 'Tugas berhasil diterima' . ($score !== null ? ' dan dinilai.' : '.') . ' Notifikasi siswa sudah terkirim.',
            'revision' => 'Status Perlu Revisi tersimpan. Notifikasi siswa sudah terkirim.',
            'rejected' => 'Status Ditolak tersimpan. Notifikasi siswa sudah terkirim.',
        };
        return redirect($reviewUrl)->with('flash', ['type' => 'success', 'message' => $msg]);
    }


    public function submissionSimilarity(Request $request, $id)
    {
        $sub = DB::table('assignment_submissions as sub')
            ->join('assignments as a','a.id','=','sub.assignment_id')
            ->join('users as u','u.id','=','sub.student_id')
            ->join('classes as c','c.id','=','a.class_id')
            ->leftJoin('levels as l','l.id','=','c.level_id')
            ->where('sub.id',(int)$id)->where('a.teacher_id',$request->user()->id)
            ->select('sub.*','a.title as assignment_title','a.teacher_id','u.full_name as student_name','u.identifier as student_number','c.name as class_name','l.code as level_code')
            ->first();
        if (!$sub) return redirect('/teacher/submissions')->with('flash',['type'=>'danger','message'=>'Pengumpulan tidak ditemukan.']);

        $text = \App\Support\Similarity::submissionText((int)$sub->id);
        $checks = DB::table('assignment_similarity_checks as sc')
            ->join('assignment_submissions as os','os.id','=','sc.compared_submission_id')
            ->join('users as ou','ou.id','=','sc.compared_student_id')
            ->join('assignments as oa','oa.id','=','os.assignment_id')
            ->join('classes as oc','oc.id','=','oa.class_id')
            ->leftJoin('levels as ol','ol.id','=','oc.level_id')
            ->where('sc.submission_id', $sub->id)
            ->orderByDesc('sc.similarity_percent')
            ->select('sc.*','ou.full_name as other_name','ou.identifier as other_number','oc.name as other_class','ol.code as other_level','os.submitted_at as other_submitted_at')
            ->get();

        $otherTexts = [];
        foreach ($checks as $ck) {
            $otherTexts[$ck->compared_submission_id] = \App\Support\Similarity::submissionText((int)$ck->compared_submission_id);
        }

        // urutan pengumpulan semua submission tugas sama (lintas kelas)
        $order = DB::table('assignment_submissions as sub2')
            ->join('assignments as a2','a2.id','=','sub2.assignment_id')
            ->join('users as u2','u2.id','=','sub2.student_id')
            ->join('classes as c2','c2.id','=','a2.class_id')
            ->leftJoin('levels as l2','l2.id','=','c2.level_id')
            ->where('a2.teacher_id', $sub->teacher_id)
            ->where('a2.title', $sub->assignment_title)
            ->where('a2.subject_id', DB::table('assignments')->where('id',$sub->assignment_id)->value('subject_id'))
            ->select('sub2.id','sub2.submitted_at','u2.full_name as student_name','c2.name as class_name','l2.code as level_code')
            ->orderBy('sub2.submitted_at')->get();

        return view('teacher.submission-similarity', compact('sub','text','checks','otherTexts','order'));
    }
    private static function scoreCategory(?float $score): ?array
    {
        if ($score === null) return null;
        if ($score <= 60) return ['label' => 'Perlu Bimbingan', 'color' => '#DC2626', 'color_name' => 'Merah', 'bg' => '#FEF2F2', 'message' => 'Nilaimu masih perlu ditingkatkan. Yuk, diskusikan kembali materi ini bersama guru agar kamu lebih memahami bagian yang belum dikuasai.'];
        if ($score <= 75) return ['label' => 'Cukup', 'color' => '#D97706', 'color_name' => 'Kuning', 'bg' => '#FFFBEB', 'message' => 'Bagus, kamu sudah berusaha! Namun, masih ada beberapa hal yang perlu ditingkatkan. Yuk, lakukan latihan mandiri kembali agar hasil belajarmu semakin memuaskan.'];
        if ($score <= 80) return ['label' => 'Baik', 'color' => '#16A34A', 'color_name' => 'Hijau', 'bg' => '#F0FDF4', 'message' => 'Kerja bagus! Kamu sudah memahami materi dengan baik. Pertahankan hasil belajarmu dan terus tingkatkan kemampuanmu, ya!'];
        return ['label' => 'Sangat Baik', 'color' => '#2563EB', 'color_name' => 'Biru', 'bg' => '#EFF6FF', 'message' => 'Luar biasa! Kamu berhasil memperoleh hasil yang sangat baik. Pertahankan prestasimu dan jangan berhenti belajar. Teruslah berkembang!'];
    }
}
