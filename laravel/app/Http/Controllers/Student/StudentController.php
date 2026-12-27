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
                ->where(function($w){ $w->where('s.confirmation_status','confirmed')->orWhereNull('s.confirmation_status'); })
                ->where(function($w){ $w->where('ar.approval_status','confirmed')->orWhereNull('ar.approval_status'); })
                ->where('s.attendance_date', '>=', now()->startOfMonth()->toDateString())
                ->count(),
            'pending_assignments' => DB::table('assignments as a')
                ->where('a.class_id', $user->class_id)
                ->where('a.is_published', 1)
                ->where('a.due_at', '>=', now())
                ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('assignment_exclusions as ex')
                    ->whereColumn('ex.assignment_id', 'a.id')->where('ex.student_id', $user->id))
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
            ->where('a.class_id', $user->class_id)->where('a.is_published', 1)->where(function($q){ $q->whereNull('a.starts_at')->orWhere('a.starts_at','<=',now()); })
            ->where(function($q) use ($user) {
                $q->whereNotExists(fn($r) => $r->selectRaw(1)->from('assignment_recipients as ar')->whereColumn('ar.assignment_id','a.id')->whereNotNull('ar.student_id'))
                  ->orWhereExists(fn($r) => $r->selectRaw(1)->from('assignment_recipients as ar')->whereColumn('ar.assignment_id','a.id')->where('ar.student_id', $user->id));
            })
            ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('assignment_exclusions as ex')
                ->whereColumn('ex.assignment_id', 'a.id')->where('ex.student_id', $user->id))
            ->select('a.*', 's.name as subject_name', 'u.full_name as teacher_name', 'sub.id as submission_id',
                'sub.submitted_at', 'sub.score', 'sub.feedback', 'sub.stored_file_name', 'sub.status as submission_status', 'sub.review_reason', 'sub.reviewed_at', 'sub.graded_at')
            ->selectRaw('(SELECT COUNT(*) FROM assignment_submission_versions v WHERE v.assignment_id=a.id AND v.student_id=?) AS version_count', [$user->id])
            ->orderBy('a.due_at')->get();

        $assignmentIds = $assignments->pluck('id')->all();
        $questionsByAssignment = collect();
        $optionsByQuestion = collect();
        $myAnswers = collect();
        if (!empty($assignmentIds) && DB::getSchemaBuilder()->hasTable('assignment_questions')) {
            $questions = DB::table('assignment_questions')->whereIn('assignment_id', $assignmentIds)->orderBy('order_no')->get();
            $questionsByAssignment = $questions->groupBy('assignment_id');
            $qIds = $questions->pluck('id')->all();
            if (!empty($qIds) && DB::getSchemaBuilder()->hasTable('assignment_question_options')) {
                $optionsByQuestion = DB::table('assignment_question_options')->whereIn('question_id', $qIds)->orderBy('order_no')->get()->groupBy('question_id');
            }
            $submissionIds = $assignments->pluck('submission_id')->filter()->all();
            if (!empty($submissionIds) && DB::getSchemaBuilder()->hasTable('assignment_submission_answers')) {
                $myAnswers = DB::table('assignment_submission_answers')->whereIn('submission_id', $submissionIds)->get()->keyBy(fn($r) => $r->submission_id.'-'.$r->question_id);
            }
        }

        return view('student.assignments', compact('assignments', 'questionsByAssignment', 'optionsByQuestion', 'myAnswers'));
    }

    public function submit(Request $request, $id)
    {
        $user = $request->user();
        $assignment = DB::table('assignments')->where('id', (int) $id)->where('class_id', $user->class_id)->where('is_published', 1)->first();
        if (! $assignment) {
            return redirect('/student/assignments')->with('flash', ['type' => 'danger', 'message' => 'Tugas tidak ditemukan atau bukan untuk kelas Anda.']);
        }
        $hasIndividualRecipients = DB::table('assignment_recipients')
            ->where('assignment_id', $assignment->id)->whereNotNull('student_id')->exists();
        if ($hasIndividualRecipients && ! DB::table('assignment_recipients')
            ->where('assignment_id', $assignment->id)->where('student_id', $user->id)->exists()) {
            return redirect('/student/assignments')->with('flash', ['type' => 'warning', 'message' => 'Anda bukan penerima tugas ini.']);
        }
        $excluded = DB::table('assignment_exclusions')->where('assignment_id', $assignment->id)->where('student_id', $user->id)->exists();
        if ($excluded) {
            return redirect('/student/assignments')->with('flash', ['type' => 'warning', 'message' => 'Anda dikecualikan dari tugas ini oleh guru.']);
        }
        $file = $request->file('attachment');
        $answer = trim((string) $request->input('answer_text'));
        $questionAnswers = (array) $request->input('answers', []);
        $hasQuestionAnswers = collect($questionAnswers)->filter(fn($v) => is_array($v) ? trim((string)($v['text'] ?? '')) !== '' || !empty($v['option_id']) : trim((string)$v) !== '')->isNotEmpty();
        if ($answer === '' && ! $file && !$hasQuestionAnswers) {
            return redirect('/student/assignments')->with('flash', ['type' => 'warning', 'message' => 'Isi jawaban, pilih opsi, atau lampirkan file terlebih dahulu.']);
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
            $statusNow = $existing->status ?? 'submitted';
            $allowResubmit = (bool) ($assignment->allow_resubmit ?? true);
            if ($statusNow === 'accepted') {
                return redirect('/student/assignments')->with('flash', ['type' => 'warning', 'message' => 'Tugas ini sudah diterima dan tidak perlu dikumpulkan ulang.']);
            }
            if ($statusNow === 'rejected' && !$allowResubmit) {
                return redirect('/student/assignments')->with('flash', ['type' => 'warning', 'message' => 'Tugas ini ditolak dan pengumpulan ulang tidak diizinkan untuk tugas ini.']);
            }
            if ($statusNow === 'revision' && !$allowResubmit) {
                // revisi biasanya diizinkan; hormati pengaturan tugas bila dinonaktifkan
                return redirect('/student/assignments')->with('flash', ['type' => 'warning', 'message' => 'Pengumpulan ulang tidak diizinkan untuk tugas ini.']);
            }
            DB::table('assignment_submission_versions')->insert([
                'submission_id' => $existing->id, 'assignment_id' => $assignment->id, 'student_id' => $user->id,
                'answer_text' => $existing->answer_text, 'stored_file_name' => $existing->stored_file_name,
                'original_file_name' => $existing->original_file_name, 'submitted_at' => $existing->submitted_at,
                'score' => $existing->score, 'feedback' => $existing->feedback, 'graded_at' => $existing->graded_at,
                'status' => $existing->status ?? 'submitted', 'review_reason' => $existing->review_reason ?? null,
                'reviewed_at' => $existing->reviewed_at ?? null, 'graded_by' => $existing->graded_by ?? null,
            ]);
        }
        $isResubmit = (bool) $existing;
        DB::statement('INSERT INTO assignment_submissions (assignment_id, student_id, answer_text, stored_file_name, original_file_name, submitted_at, status)
            VALUES (?, ?, ?, ?, ?, NOW(), ?)
            ON DUPLICATE KEY UPDATE answer_text=VALUES(answer_text), stored_file_name=COALESCE(VALUES(stored_file_name), stored_file_name),
            original_file_name=COALESCE(VALUES(original_file_name), original_file_name), submitted_at=NOW(),
            status=VALUES(status), score=NULL, feedback=NULL, graded_by=NULL, graded_at=NULL, review_reason=NULL, reviewed_at=NULL',
            [$assignment->id, $user->id, $answer !== '' ? $answer : null, $storedName, $originalName, 'submitted']);

        Audit::log($request, $isResubmit ? 'student.assignment_resubmitted' : 'student.assignment_submitted', 'assignment', $assignment->id, [
            'late' => strtotime((string) $assignment->due_at) < time(), 'versionArchived' => (bool) $existing,
        ]);

        $submissionRow = DB::table('assignment_submissions')->where('assignment_id', $assignment->id)->where('student_id', $user->id)->first();
        // Simpan jawaban soal digital (PG/Esai)
        if ($submissionRow && DB::getSchemaBuilder()->hasTable('assignment_questions')) {
            $questions = DB::table('assignment_questions')->where('assignment_id', $assignment->id)->get();
            foreach ($questions as $q) {
                $ans = $questionAnswers[$q->id] ?? null;
                $optionId = null; $answerText = null; $isCorrect = null; $autoScore = null;
                if ($q->type === 'mcq') {
                    $optionId = is_array($ans) ? (int)($ans['option_id'] ?? 0) : (int)$ans;
                    if ($optionId <= 0) $optionId = null;
                    if ($optionId) {
                        $opt = DB::table('assignment_question_options')->where('id', $optionId)->where('question_id', $q->id)->first();
                        if (!$opt) { $optionId = null; }
                        else {
                            $isCorrect = (bool) $opt->is_correct;
                            // auto-score hanya jika ada kunci jawaban pada soal ini
                            $hasKey = DB::table('assignment_question_options')->where('question_id', $q->id)->where('is_correct', 1)->exists();
                            if ($hasKey) $autoScore = $isCorrect ? (float)$q->points : 0.0;
                        }
                    }
                } else {
                    $answerText = is_array($ans) ? trim((string)($ans['text'] ?? '')) : trim((string)($ans ?? ''));
                    if ($answerText === '') $answerText = null;
                }
                if (DB::getSchemaBuilder()->hasTable('assignment_submission_answers')) {
                    DB::table('assignment_submission_answers')->updateOrInsert(
                        ['submission_id' => $submissionRow->id, 'question_id' => $q->id],
                        ['option_id' => $optionId, 'answer_text' => $answerText, 'is_correct' => is_null($isCorrect) ? null : ($isCorrect ? 1 : 0), 'score' => $autoScore, 'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }
        }

        // Cek kemiripan (best effort)
        try { if ($submissionRow && \App\Support\Settings::bool('similarity_enabled', true)) \App\Jobs\CheckSimilarityJob::dispatchUnique((int)$submissionRow->id); } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('similarity_dispatch_failed', ['submission_id'=>$submissionRow->id ?? null,'error'=>$e->getMessage()]); }

        // Notifikasi ke guru
        $class = DB::table('classes as c')->leftJoin('levels as l', 'l.id', '=', 'c.level_id')->where('c.id', $user->class_id)->select('c.name', 'l.code as level_code')->first();
        $classLabel = $class ? trim(($class->level_code ? $class->level_code . ' ' : '') . $class->name) : 'Kelas';
        $subject = DB::table('subjects')->where('id', $assignment->subject_id)->value('name');
        $submissionRow = DB::table('assignment_submissions')->where('assignment_id', $assignment->id)->where('student_id', $user->id)->first();
        $time = now()->format('d-m-Y H:i');
        $link = '/teacher/submissions?highlight=' . ($submissionRow->id ?? '');
        if ($isResubmit) {
            $title = 'Siswa Telah Mengumpulkan Ulang Tugas';
            $body = "Halo, Guru!\n\n" . $user->full_name . " telah mengumpulkan ulang tugas setelah melakukan perbaikan.\n\n"
                . "Informasi Pengumpulan:\n- Nama Siswa: " . $user->full_name . "\n- Kelas: " . $classLabel . "\n- Mata Pelajaran: " . ($subject ?? '-') . "\n- Nama Tugas: " . $assignment->title . "\n- Waktu Pengumpulan: " . $time . "\n\nStatus: Menunggu Pemeriksaan Ulang.\n\nSilakan periksa kembali hasil perbaikan yang telah dikumpulkan siswa.";
        } else {
            $title = 'Tugas Baru Telah Dikumpulkan';
            $body = "Halo, Guru!\n\nAda tugas baru yang telah dikumpulkan oleh siswa.\n\n"
                . "Informasi Pengumpulan:\n- Nama Siswa: " . $user->full_name . "\n- Kelas: " . $classLabel . "\n- Mata Pelajaran: " . ($subject ?? '-') . "\n- Nama Tugas: " . $assignment->title . "\n- Waktu Pengumpulan: " . $time . "\n\nStatus: Menunggu Pemeriksaan.\n\nSilakan periksa hasil pekerjaan siswa dan berikan penilaian atau catatan jika diperlukan.";
        }
        \App\Support\Notify::send((int) $assignment->teacher_id, $title, $body, $link, $isResubmit ? 'assignment_resubmitted' : 'assignment_submitted', [
            'assignment_id' => $assignment->id,
            'submission_id' => $submissionRow->id ?? null,
            'student_id' => $user->id,
            'class_id' => $user->class_id,
        ]);

        $late = strtotime((string) $assignment->due_at) < time();
        return redirect('/student/assignments')->with('flash', ['type' => 'success', 'message' => $late ? 'Tugas berhasil dikirim (tercatat terlambat).' : ($isResubmit ? 'Tugas berhasil dikumpulkan ulang.' : 'Tugas berhasil dikirim.')]);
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
            ->leftJoin('users as t', 't.id', '=', 'sub.graded_by')
            ->where('sub.assignment_id', $assignment->id)->where('sub.student_id', $user->id)
            ->select('sub.id', 'sub.answer_text', 'sub.original_file_name', 'sub.stored_file_name', 'sub.submitted_at',
                'sub.score', 'sub.feedback', 'sub.graded_at', 'sub.status', 'sub.review_reason', 'sub.reviewed_at',
                'sub.graded_by', 'a.max_score', 'a.allow_resubmit', 't.full_name as teacher_name')
            ->first();
        $questions = collect();
        $answers = collect();
        if (DB::getSchemaBuilder()->hasTable('assignment_questions')) {
            $questions = DB::table('assignment_questions')->where('assignment_id', $assignment->id)->orderBy('order_no')->get();
        }
        if ($current && DB::getSchemaBuilder()->hasTable('assignment_submission_answers')) {
            $answers = DB::table('assignment_submission_answers as sa')
                ->leftJoin('assignment_question_options as qo','qo.id','=','sa.option_id')
                ->where('sa.submission_id', $current->id)
                ->select('sa.*','qo.option_key','qo.option_text')
                ->get()->keyBy('question_id');
        }
        return view('student.submission-history', compact('assignment', 'versions', 'current', 'questions', 'answers'));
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

    private function classRole(int $studentId, ?int $classId, string $roleType): bool
    {
        if (!$classId) return false;
        return DB::table('class_student_roles')
            ->where('class_id', $classId)->where('student_user_id', $studentId)
            ->where('role_type', $roleType)->where('status', 'active')->exists();
    }

    public function classAttendance(Request $request)
    {
        $user = $request->user();
        if (!$this->classRole($user->id, $user->class_id, 'ketua_kelas')) {
            abort(403, 'Fitur ini khusus Ketua Kelas yang ditetapkan admin/wali kelas.');
        }
        $classId = (int) $user->class_id;
        $subjectId = (int) $request->query('subject_id');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? $request->query('date') : now()->toDateString();
        $subjects = DB::table('teaching_assignments as ta')->join('subjects as s','s.id','=','ta.subject_id')
            ->where('ta.class_id', $classId)->select('s.id','s.name')->distinct()->orderBy('s.name')->get();
        if (!$subjectId && $subjects->count()) $subjectId = (int)$subjects->first()->id;
        $students = DB::table('users')->where('role','student')->where('class_id',$classId)->where('is_active',1)->orderBy('full_name')->get(['id','identifier','full_name']);
        $existing = collect();
        $session = null;
        if ($subjectId) {
            $session = DB::table('attendance_sessions')->where(['class_id'=>$classId,'subject_id'=>$subjectId,'attendance_date'=>$date])->orderByDesc('id')->first();
            if ($session) {
                $existing = DB::table('attendance_records')->where('session_id', $session->id)->get()->keyBy('student_id');
            }
        }
        return view('student.class-attendance', compact('subjects','subjectId','date','students','existing','session'));
    }

    public function submitClassAttendance(Request $request)
    {
        $user = $request->user();
        if (!$this->classRole($user->id, $user->class_id, 'ketua_kelas')) {
            abort(403, 'Fitur ini khusus Ketua Kelas.');
        }
        $classId = (int) $user->class_id;
        $subjectId = (int) $request->input('subject_id');
        $date = (string) $request->input('attendance_date');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$subjectId) {
            return back()->with('flash',['type'=>'danger','message'=>'Data absensi tidak valid.']);
        }
        $teacherId = DB::table('teaching_assignments')->where('class_id',$classId)->where('subject_id',$subjectId)->value('teacher_id');
        if (!$teacherId) {
            return back()->with('flash',['type'=>'danger','message'=>'Guru/mapel untuk kelas ini tidak ditemukan.']);
        }
        $sessionId = DB::transaction(function () use ($request,$user,$classId,$subjectId,$date,$teacherId) {
            $session = DB::table('attendance_sessions')->where(['class_id'=>$classId,'subject_id'=>$subjectId,'attendance_date'=>$date])->orderByDesc('id')->first();
            if ($session && $session->confirmation_status === 'confirmed' && $session->source_role !== 'ketua_kelas') {
                // jangan timpa sesi guru yang sudah confirmed
            }
            if (!$session) {
                $sessionId = DB::table('attendance_sessions')->insertGetId([
                    'class_id'=>$classId,'subject_id'=>$subjectId,'teacher_id'=>$teacherId,'submitted_by'=>$user->id,
                    'source_role'=>'ketua_kelas','confirmation_status'=>'pending','confirmed_by'=>null,'confirmed_at'=>null,
                    'attendance_date'=>$date,'starts_at'=>$request->input('starts_at') ?: null,'notes'=>$request->input('notes') ?: null,'created_at'=>now(),
                ]);
            } else {
                $sessionId = $session->id;
                DB::table('attendance_sessions')->where('id',$sessionId)->update([
                    'submitted_by'=>$user->id,'source_role'=>'ketua_kelas','confirmation_status'=>'pending','confirmed_by'=>null,'confirmed_at'=>null,
                    'starts_at'=>$request->input('starts_at') ?: null,'notes'=>$request->input('notes') ?: null,
                ]);
            }
            $studentIds = DB::table('users')->where('role','student')->where('class_id',$classId)->where('is_active',1)->pluck('id');
            $statuses = (array) $request->input('status', []);
            $times = (array) $request->input('checked_in_at', []);
            $notes = (array) $request->input('note', []);
            $allowed = ['present','late','sick','permission','absent'];
            foreach ($studentIds as $studentId) {
                $key = 'id_'.$studentId;
                $status = in_array($statuses[$key] ?? null, $allowed, true) ? $statuses[$key] : 'absent';
                $time = !empty($times[$key]) ? substr((string)$times[$key],0,5) : null;
                $checkedInAt = $time ? "{$date} {$time}:00" : null;
                DB::statement('INSERT INTO attendance_records (session_id, student_id, status, checked_in_at, note, marked_by, approval_status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE status=VALUES(status), checked_in_at=VALUES(checked_in_at), note=VALUES(note), marked_by=VALUES(marked_by), approval_status=VALUES(approval_status)',
                    [$sessionId, $studentId, $status, $checkedInAt, mb_substr((string)($notes[$key] ?? ''),0,500), $user->id, 'pending']);
            }
            return $sessionId;
        });

        $teacherName = DB::table('users')->where('id',$teacherId)->value('full_name');
        if ($teacherName) {
            \App\Support\Notify::send((int)$teacherId, 'Absensi kelas menunggu persetujuan', 'Ketua kelas mengirim absensi tanggal '.$date.' dan menunggu ACC.', '/teacher/attendance-approvals', 'attendance_approval', ['session_id'=>$sessionId,'class_id'=>$classId]);
        }
        \App\Support\Audit::log($request, 'student.attendance_submitted_pending', 'attendance_session', $sessionId, ['classId'=>$classId,'subjectId'=>$subjectId,'date'=>$date]);

        return redirect('/student/class-attendance?subject_id='.$subjectId.'&date='.$date)->with('flash',['type'=>'success','message'=>'Absensi dikirim sebagai draft/pending. Menunggu persetujuan wali kelas/guru.']);
    }
}


