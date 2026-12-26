<?php

namespace App\Http\Controllers\StudentReports;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudentReports\StudentReportRoutingService;
use App\Services\StudentReports\StudentReportWorkflowService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StudentReportController extends Controller
{
    public function __construct(
        private readonly StudentReportRoutingService $routing,
        private readonly StudentReportWorkflowService $workflow,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = DB::table('student_reports as r')
            ->leftJoin('users as reporter', 'reporter.id', '=', 'r.reporter_id')
            ->leftJoin('classes as c', 'c.id', '=', 'r.class_id')
            ->select('r.*', 'reporter.full_name as reporter_name', 'c.name as class_name');

        if ($user->role === 'student') {
            $query->where('r.reporter_id', $user->id);
        } elseif ($user->role === 'admin') {
            abort_unless(Gate::forUser($user)->allows('admin.access'), 403);
        } else {
            $query->whereExists(function ($subquery) use ($user) {
                $subquery->selectRaw('1')
                    ->from('student_report_participants as p')
                    ->whereColumn('p.report_id', 'r.id')
                    ->where('p.user_id', $user->id);
            });
        }

        $reports = $query->orderByDesc('r.updated_at')->paginate(20)->withQueryString();

        return view('student-reports.index', [
            'reports' => $reports,
            'isStudent' => $user->role === 'student',
            'isAdmin' => $user->role === 'admin',
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user();
        $options = collect([
            'issue' => ['title' => 'Kendala', 'options' => $this->routing->optionsFor($student, 'issue')],
            'violation' => ['title' => 'Pelanggaran', 'options' => $this->routing->optionsFor($student, 'violation')],
            'emergency' => ['title' => 'Darurat', 'options' => $this->routing->optionsFor($student, 'emergency')],
        ])->filter(fn (array $group) => $group['options'] !== []);

        return view('student-reports.create', compact('options'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'student', 403);
        $validated = $request->validate([
            'route_option' => ['required', 'string', 'max:220'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:10000'],
            'urgency' => ['required', Rule::in(['normal', 'high'])],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:20480', 'mimes:jpg,jpeg,png,webp,mp4,webm,pdf,doc,docx,txt'],
        ]);
        [$category, $routeOption] = array_pad(explode('|', $validated['route_option'], 2), 2, '');
        if (!in_array($category, ['issue', 'violation', 'emergency'], true) || $routeOption === '') {
            abort(422, 'Tujuan laporan tidak valid.');
        }
        $reportId = $this->workflow->create(
            $request->user(),
            [
                'category' => $category,
                'route_option' => $routeOption,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'urgency' => $validated['urgency'],
            ],
            $request->file('attachments', []),
            $request
        );

        return redirect('/student/reports/' . $reportId)->with('flash', [
            'type' => 'success',
            'message' => 'Laporan berhasil dikirim.',
        ]);
    }

    public function show(Request $request, int $id)
    {
        $report = $this->report($id);
        abort_unless($this->workflow->canView($request->user(), $report), 403);
        $messages = DB::table('student_report_messages as m')
            ->leftJoin('users as u', 'u.id', '=', 'm.author_id')
            ->where('m.report_id', $id)
            ->orderBy('m.id')
            ->get(['m.*', 'u.full_name as author_name']);
        $attachments = DB::table('student_report_attachments')->where('report_id', $id)->get()->groupBy('message_id');
        $canHandle = $this->workflow->canHandle($request->user(), $report);

        return view('student-reports.show', [
            'report' => $report,
            'messages' => $messages,
            'attachmentsByMessage' => $attachments,
            'canHandle' => $canHandle,
            'canRespond' => $this->workflow->mayRespond($request->user(), $report),
            'isOwner' => (int) $report->reporter_id === (int) $request->user()->id,
            'appealCount' => $this->workflow->appealCount($report),
            'escalationOptions' => $canHandle ? $this->workflow->escalationOptions($report) : [],
        ]);
    }

    public function message(Request $request, int $id)
    {
        $report = $this->report($id);
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:20480', 'mimes:jpg,jpeg,png,webp,mp4,webm,pdf,doc,docx,txt'],
        ]);
        $this->workflow->sendMessage($request->user(), $report, $data['body'] ?? null, $request->file('attachments', []));
        Audit::log($request, 'student_report.message_sent', 'student_report', $id);

        return back()->with('flash', ['type' => 'success', 'message' => 'Pesan berhasil dikirim.']);
    }

    public function appeal(Request $request, int $id)
    {
        $report = $this->report($id);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:5000']]);
        $number = $this->workflow->submitAppeal($request->user(), $report, $data['reason']);
        Audit::log($request, 'student_report.appeal_submitted', 'student_report', $id, ['appeal_number' => $number]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Banding ke-' . $number . ' berhasil dikirim.']);
    }

    public function escalate(Request $request, int $id)
    {
        $report = $this->report($id);
        $data = $request->validate([
            'stage' => ['required', 'string', 'max:40'],
            'trigger' => ['required', Rule::in(['appeal', 'emergency', 'organization_direct_homeroom'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $this->workflow->escalate($request->user(), $report, $data['stage'], $data['trigger'], $data['reason'] ?? null);
        Audit::log($request, 'student_report.escalated', 'student_report', $id, [
            'stage' => $data['stage'],
            'trigger' => $data['trigger'],
        ]);

        return redirect($this->detailPath($request->user(), $id))->with('flash', ['type' => 'success', 'message' => 'Laporan berhasil dieskalasikan.']);
    }

    public function continue(Request $request, int $id)
    {
        $this->workflow->continueAfterTimeout($request->user(), $this->report($id));
        Audit::log($request, 'student_report.continued', 'student_report', $id);

        return back()->with('flash', ['type' => 'success', 'message' => 'Laporan dilanjutkan kembali.']);
    }

    public function close(Request $request, int $id)
    {
        $this->workflow->closeAfterTimeout($request->user(), $this->report($id));
        Audit::log($request, 'student_report.closed', 'student_report', $id);

        return back()->with('flash', ['type' => 'success', 'message' => 'Laporan ditutup.']);
    }

    public function resolve(Request $request, int $id)
    {
        $report = $this->report($id);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->workflow->resolve($request->user(), $report, $data['reason'] ?? null);
        Audit::log($request, 'student_report.resolved', 'student_report', $id);

        return redirect($this->detailPath($request->user(), $id))->with('flash', ['type' => 'success', 'message' => 'Laporan ditandai selesai.']);
    }

    public function attachment(Request $request, int $attachmentId)
    {
        $attachment = DB::table('student_report_attachments')->where('id', $attachmentId)->first();
        abort_unless($attachment, 404);
        abort_unless($this->workflow->canView($request->user(), $this->report((int) $attachment->report_id)), 403);
        abort_unless(Storage::disk('local')->exists($attachment->storage_path), 404);
        Audit::log($request, 'student_report.attachment_downloaded', 'student_report', $attachment->report_id, [
            'attachment_id' => $attachment->id,
        ]);

        return Storage::disk('local')->download(
            $attachment->storage_path,
            'lampiran-' . $attachment->id . '.' . $attachment->extension,
            ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff']
        );
    }

    public function settings(Request $request)
    {
        abort_unless($request->user()->role === 'admin' && Gate::forUser($request->user())->allows('admin.access'), 403);
        return view('student-reports.settings', ['days' => $this->workflow->noResponseDays()]);
    }

    public function updateSettings(Request $request)
    {
        abort_unless($request->user()->role === 'admin' && Gate::forUser($request->user())->allows('admin.access'), 403);
        $data = $request->validate(['no_response_days' => ['required', 'integer', 'min:1', 'max:30']]);
        DB::transaction(function () use ($data, $request) {
            $values = [
                'value' => (string) $data['no_response_days'],
                'updated_by' => $request->user()->id,
                'updated_at' => now(),
            ];
            $exists = DB::table('student_report_settings')->where('key', 'no_response_days')->exists();
            if ($exists) {
                DB::table('student_report_settings')->where('key', 'no_response_days')->update($values);
            } else {
                DB::table('student_report_settings')->insert($values + [
                    'key' => 'no_response_days',
                    'created_at' => now(),
                ]);
            }
        });
        Audit::log($request, 'student_report.sla_updated', 'student_report_settings', null, [
            'no_response_days' => (int) $data['no_response_days'],
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Pengaturan batas waktu disimpan.']);
    }

    private function report(int $id): object
    {
        $report = DB::table('student_reports as r')
            ->leftJoin('users as reporter', 'reporter.id', '=', 'r.reporter_id')
            ->leftJoin('classes as c', 'c.id', '=', 'r.class_id')
            ->leftJoin('school_organizations as o', 'o.id', '=', 'r.organization_id')
            ->where('r.id', $id)
            ->first(['r.*', 'reporter.full_name as reporter_name', 'c.name as class_name', 'o.name as organization_name']);
        abort_unless($report, 404);

        return $report;
    }

    private function detailPath(User $user, int $id): string
    {
        return match ($user->role) {
            'student' => '/student/reports/' . $id,
            'teacher' => '/teacher/student-reports/' . $id,
            default => '/admin/student-reports/' . $id,
        };
    }
}
