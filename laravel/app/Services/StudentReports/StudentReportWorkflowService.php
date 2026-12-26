<?php

namespace App\Services\StudentReports;

use App\Models\User;
use App\Support\Audit;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StudentReportWorkflowService
{
    private const TERMINAL_STATUSES = ['resolved', 'closed'];

    public function __construct(
        private readonly StudentReportRoutingService $routing,
        private readonly StudentReportAttachmentService $attachments,
    ) {
    }

    public function create(User $student, array $data, array $files, Request $request): int
    {
        $option = $this->routing->findOption($student, $data['category'], $data['route_option']);
        if (!$option) {
            throw ValidationException::withMessages([
                'route_option' => 'Pilih tujuan awal yang tersedia untuk jabatan dan kelas Anda.',
            ]);
        }

        $recipientIds = $this->routing->recipientIds(
            $option['stage'],
            (int) ($student->class_id ?? 0) ?: null,
            $option['organization_id']
        );
        $recipientIds = array_values(array_diff($recipientIds, [(int) $student->id]));
        $unassigned = $recipientIds === [];
        if ($unassigned) {
            $recipientIds = $this->routing->recipientIds('unassigned', null, null);
        }

        $storedPaths = [];
        try {
            $reportId = DB::transaction(function () use ($student, $data, $files, $option, $recipientIds, $unassigned, &$storedPaths) {
                $status = $unassigned ? 'unassigned' : 'awaiting_response';
                $reportId = DB::table('student_reports')->insertGetId([
                    'tenant_id' => 1,
                    'reporter_id' => $student->id,
                    'class_id' => $student->class_id,
                    'organization_id' => $option['organization_id'],
                    'category' => $data['category'],
                    'urgency' => $data['category'] === 'emergency' ? 'high' : $data['urgency'],
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'route_context' => $option['context'],
                    'initial_stage' => $option['stage'],
                    'requested_stage' => $unassigned ? $option['stage'] : null,
                    'current_stage' => $unassigned ? 'unassigned' : $option['stage'],
                    'status' => $status,
                    'response_deadline_at' => $unassigned ? null : now()->addDays($this->noResponseDays()),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $participantStage = $unassigned ? 'unassigned' : $option['stage'];
                $this->addCurrentParticipants($reportId, $participantStage, $recipientIds);
                $this->addStatusHistory($reportId, null, $status, $student->id, $unassigned
                    ? 'Petugas tujuan belum tersedia; laporan masuk antrean administrasi.'
                    : 'Laporan dikirim.');
                $this->addSystemMessage($reportId, $unassigned
                    ? 'Petugas untuk tujuan awal belum ditugaskan. Administrasi sekolah telah diberi tahu.'
                    : 'Laporan dikirim kepada ' . $this->routing->stageLabel($option['stage']) . '.');
                $storedPaths = $this->attachments->storeMany($files, $reportId, null, (int) $student->id);

                return $reportId;
            });
        } catch (\Throwable $exception) {
            $this->attachments->deleteStorageFiles($storedPaths);
            throw $exception;
        }

        $this->notifyUsers(
            $recipientIds,
            $reportId,
            $data['category'] === 'emergency' ? 'Laporan DARURAT baru' : 'Laporan siswa baru',
            $student->full_name . ' mengirim laporan: ' . trim($data['title']),
            $data['category'] === 'emergency' ? 'student_report_emergency' : 'student_report_assigned'
        );
        Audit::log($request, 'student_report.created', 'student_report', $reportId, [
            'category' => $data['category'],
            'status' => $unassigned ? 'unassigned' : 'awaiting_response',
            'initial_stage' => $option['stage'],
        ]);

        return $reportId;
    }

    public function canView(User $user, object $report): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        if ((int) $report->reporter_id === (int) $user->id) {
            return true;
        }

        return DB::table('student_report_participants')
            ->where('report_id', $report->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function canHandle(User $user, object $report): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        if (in_array($report->status, self::TERMINAL_STATUSES, true) || !(bool) $user->is_active) {
            return false;
        }

        $assigned = DB::table('student_report_participants')
            ->where('report_id', $report->id)
            ->where('user_id', $user->id)
            ->where('stage', $report->current_stage)
            ->where('is_current', 1)
            ->exists();
        if (!$assigned) {
            return false;
        }

        if ($user->role === 'teacher') {
            return true;
        }
        if ($user->role !== 'student') {
            return false;
        }

        return match ($report->current_stage) {
            'class_chair' => $this->hasClassRole((int) $user->id, (int) $report->class_id, 'ketua_kelas'),
            'organization_chair' => $this->hasOrganizationPosition($report, (int) $user->id, 'chair'),
            'organization_vice_chair' => $this->hasOrganizationPosition($report, (int) $user->id, 'vice_chair'),
            default => false,
        };
    }

    public function mayRespond(User $user, object $report): bool
    {
        return (int) $report->reporter_id === (int) $user->id || $this->canHandle($user, $report);
    }

    public function sendMessage(User $user, object $report, ?string $body, array $files): void
    {
        if (!$this->mayRespond($user, $report)) {
            abort(403);
        }
        if (in_array($report->status, self::TERMINAL_STATUSES, true)) {
            abort(409, 'Laporan sudah selesai atau ditutup.');
        }
        $body = trim((string) $body);
        if ($body === '' && $files === []) {
            throw ValidationException::withMessages(['body' => 'Tulis pesan atau lampirkan file.']);
        }
        if ((int) $report->reporter_id === (int) $user->id && $report->status === 'unanswered') {
            abort(409, 'Lanjutkan laporan terlebih dahulu sebelum mengirim pesan.');
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($user, $report, $body, $files, &$storedPaths) {
                $locked = DB::table('student_reports')->where('id', $report->id)->lockForUpdate()->first();
                if (!$locked || in_array($locked->status, self::TERMINAL_STATUSES, true)) {
                    abort(409, 'Laporan sudah selesai atau ditutup.');
                }
                $isOwner = (int) $locked->reporter_id === (int) $user->id;
                if (!$isOwner && !$this->canHandle($user, $locked)) {
                    abort(403);
                }
                if ($isOwner && $locked->status === 'unanswered') {
                    abort(409, 'Lanjutkan laporan terlebih dahulu sebelum mengirim pesan.');
                }

                $messageId = DB::table('student_report_messages')->insertGetId([
                    'report_id' => $locked->id,
                    'author_id' => $user->id,
                    'message_type' => 'message',
                    'body' => $body !== '' ? $body : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $storedPaths = $this->attachments->storeMany($files, (int) $locked->id, $messageId, (int) $user->id);

                if ((int) $locked->reporter_id !== (int) $user->id) {
                    $nextStatus = 'in_progress';
                    if ($locked->status !== $nextStatus) {
                        $this->addStatusHistory((int) $locked->id, $locked->status, $nextStatus, (int) $user->id, 'Petugas menanggapi laporan.');
                    }
                    DB::table('student_reports')->where('id', $locked->id)->update([
                        'status' => $nextStatus,
                        'first_response_at' => $locked->first_response_at ?? now(),
                        'response_deadline_at' => null,
                        'unanswered_at' => null,
                        'updated_at' => now(),
                    ]);
                    DB::table('student_report_participants')
                        ->where('report_id', $locked->id)
                        ->where('user_id', $user->id)
                        ->where('stage', $locked->current_stage)
                        ->where('is_current', 1)
                        ->update(['responded_at' => now(), 'updated_at' => now()]);
                }
            });
        } catch (\Throwable $exception) {
            $this->attachments->deleteStorageFiles($storedPaths);
            throw $exception;
        }

        if ((int) $report->reporter_id === (int) $user->id) {
            $this->notifyUsers($this->currentHandlerIds((int) $report->id), (int) $report->id, 'Balasan siswa untuk laporan', $user->full_name . ' mengirim pesan lanjutan.', 'student_report_message');
        } else {
            Notify::send((int) $report->reporter_id, 'Tanggapan atas laporan Anda', $user->full_name . ' menanggapi laporan Anda.', '/student/reports/' . $report->id, 'student_report_message', ['report_id' => $report->id]);
        }
    }

    public function submitAppeal(User $student, object $report, string $reason): int
    {
        if ((int) $report->reporter_id !== (int) $student->id) {
            abort(403);
        }
        if (!in_array($report->status, ['awaiting_response', 'in_progress'], true)) {
            abort(409, 'Banding hanya dapat diajukan saat laporan masih ditangani.');
        }

        $appealNumber = DB::transaction(function () use ($student, $report, $reason) {
            $locked = DB::table('student_reports')->where('id', $report->id)->lockForUpdate()->first();
            if (!$locked || !in_array($locked->status, ['awaiting_response', 'in_progress'], true)) {
                abort(409, 'Laporan tidak lagi dapat menerima banding.');
            }
            $appealNumber = (int) DB::table('student_report_appeals')
                ->where('report_id', $locked->id)
                ->where('stage', $locked->current_stage)
                ->count() + 1;
            DB::table('student_report_appeals')->insert([
                'report_id' => $locked->id,
                'student_id' => $student->id,
                'stage' => $locked->current_stage,
                'appeal_number' => $appealNumber,
                'reason' => trim($reason),
                'created_at' => now(),
            ]);
            $this->addMessage((int) $locked->id, (int) $student->id, 'appeal', 'Banding ke-' . $appealNumber . ': ' . trim($reason));

            return $appealNumber;
        });

        $this->notifyUsers($this->currentHandlerIds((int) $report->id), (int) $report->id, 'Banding siswa diajukan', $student->full_name . ' mengajukan banding pada tingkat penanganan saat ini.', 'student_report_appeal');

        return $appealNumber;
    }

    public function appealCount(object $report): int
    {
        return (int) DB::table('student_report_appeals')
            ->where('report_id', $report->id)
            ->where('stage', $report->current_stage)
            ->count();
    }

    public function escalationOptions(object $report): array
    {
        $stages = match ($report->current_stage) {
            'class_chair' => ['homeroom'],
            'organization_chair' => ['organization_advisor', 'homeroom'],
            'organization_vice_chair' => ['organization_chair', 'organization_advisor', 'homeroom'],
            'organization_advisor' => ['class_chair', 'homeroom'],
            'homeroom' => ['counselor'],
            'counselor' => ['vice_principal'],
            'vice_principal' => ['principal'],
            'unassigned' => ['class_chair', 'organization_chair', 'organization_advisor', 'homeroom', 'counselor', 'vice_principal', 'principal'],
            default => [],
        };

        return array_map(fn (string $stage) => [
            'stage' => $stage,
            'label' => $this->routing->stageLabel($stage),
            'has_recipients' => $this->routing->recipientIds($stage, (int) ($report->class_id ?? 0) ?: null, (int) ($report->organization_id ?? 0) ?: null) !== [],
        ], $stages);
    }

    public function escalate(User $actor, object $report, string $targetStage, string $trigger, ?string $reason = null): void
    {
        if (!$this->canHandle($actor, $report)) {
            abort(403);
        }

        $allowed = collect($this->escalationOptions($report))->pluck('stage')->all();
        if (!in_array($targetStage, $allowed, true)) {
            throw ValidationException::withMessages(['stage' => 'Tingkat tujuan eskalasi tidak tersedia.']);
        }
        if ($trigger === 'appeal' && $this->appealCount($report) < 3) {
            abort(409, 'Tiga banding pada tingkat ini diperlukan sebelum eskalasi.');
        }
        if ($trigger === 'emergency' && $report->category !== 'emergency') {
            abort(403);
        }
        if ($trigger === 'organization_direct_homeroom') {
            if ($report->current_stage !== 'organization_chair' || $targetStage !== 'homeroom'
                || !$this->hasOrganizationPosition($report, (int) $actor->id, 'chair')) {
                abort(403);
            }
        }
        if (!in_array($trigger, ['appeal', 'emergency', 'organization_direct_homeroom'], true)) {
            abort(403);
        }

        DB::transaction(function () use ($actor, $report, $targetStage, $trigger, $reason) {
            $locked = DB::table('student_reports')->where('id', $report->id)->lockForUpdate()->first();
            if (!$locked || in_array($locked->status, self::TERMINAL_STATUSES, true)) {
                abort(409, 'Laporan sudah selesai atau ditutup.');
            }
            if (!$this->canHandle($actor, $locked)) {
                abort(403);
            }
            $currentTargets = collect($this->escalationOptions($locked))->pluck('stage')->all();
            if (!in_array($targetStage, $currentTargets, true)) {
                throw ValidationException::withMessages(['stage' => 'Tingkat tujuan eskalasi tidak tersedia.']);
            }
            if ($trigger === 'emergency' && $locked->category !== 'emergency') {
                abort(403);
            }
            if ($trigger === 'organization_direct_homeroom'
                && ($locked->current_stage !== 'organization_chair' || $targetStage !== 'homeroom'
                    || !$this->hasOrganizationPosition($locked, (int) $actor->id, 'chair'))) {
                abort(403);
            }
            if ($trigger === 'appeal' && $this->appealCount($locked) < 3) {
                abort(409, 'Tiga banding pada tingkat ini diperlukan sebelum eskalasi.');
            }
            $fromStage = $locked->current_stage;
            $recipients = $this->routing->recipientIds($targetStage, (int) ($locked->class_id ?? 0) ?: null, (int) ($locked->organization_id ?? 0) ?: null);
            $unassigned = $recipients === [];
            if ($unassigned) {
                $recipients = $this->routing->recipientIds('unassigned', null, null);
            }
            $newStage = $unassigned ? 'unassigned' : $targetStage;
            $newStatus = $unassigned ? 'unassigned' : 'awaiting_response';
            $this->releaseCurrentParticipants((int) $locked->id);
            $this->addCurrentParticipants((int) $locked->id, $newStage, $recipients);

            DB::table('student_report_escalations')->insert([
                'report_id' => $locked->id,
                'initiated_by' => $actor->id,
                'from_stage' => $fromStage,
                'to_stage' => $targetStage,
                'trigger_type' => $trigger,
                'reason' => $reason,
                'created_at' => now(),
            ]);
            DB::table('student_reports')->where('id', $locked->id)->update([
                'current_stage' => $newStage,
                'requested_stage' => $unassigned ? $targetStage : null,
                'status' => $newStatus,
                'response_deadline_at' => $unassigned ? null : now()->addDays($this->noResponseDays()),
                'unanswered_at' => null,
                'updated_at' => now(),
            ]);
            $this->addStatusHistory((int) $locked->id, $locked->status, $newStatus, (int) $actor->id, $reason ?: 'Laporan dieskalasikan.');
            $this->addSystemMessage((int) $locked->id, $unassigned
                ? 'Tujuan eskalasi belum memiliki petugas. Administrasi sekolah diberi tahu.'
                : 'Laporan dieskalasikan ke ' . $this->routing->stageLabel($targetStage) . '.');
        });

        $recipientIds = $this->currentHandlerIds((int) $report->id);
        $this->notifyUsers($recipientIds, (int) $report->id, 'Laporan dieskalasikan', 'Laporan memerlukan penanganan pada tingkat berikutnya.', 'student_report_escalated');
        Notify::send((int) $report->reporter_id, 'Laporan Anda dieskalasikan', 'Laporan Anda diteruskan ke tingkat penanganan berikutnya.', '/student/reports/' . $report->id, 'student_report_escalated', ['report_id' => $report->id]);
    }

    public function continueAfterTimeout(User $student, object $report): void
    {
        if ((int) $report->reporter_id !== (int) $student->id || $report->status !== 'unanswered') {
            abort(403);
        }
        DB::transaction(function () use ($student, $report) {
            $locked = DB::table('student_reports')->where('id', $report->id)->lockForUpdate()->first();
            if (!$locked || (int) $locked->reporter_id !== (int) $student->id || $locked->status !== 'unanswered') {
                abort(409, 'Laporan sudah diperbarui.');
            }
            $deadline = now()->addDays($this->noResponseDays());
            DB::table('student_reports')->where('id', $locked->id)->update([
                'status' => 'awaiting_response',
                'response_deadline_at' => $deadline,
                'unanswered_at' => null,
                'continue_count' => $locked->continue_count + 1,
                'updated_at' => now(),
            ]);
            $this->addStatusHistory((int) $locked->id, 'unanswered', 'awaiting_response', (int) $student->id, 'Siswa memilih melanjutkan laporan.');
            $this->addSystemMessage((int) $locked->id, 'Siswa memilih melanjutkan laporan. Batas waktu tanggapan dimulai kembali.');
        });
        $this->notifyUsers($this->currentHandlerIds((int) $report->id), (int) $report->id, 'Laporan dilanjutkan', 'Siswa memilih melanjutkan laporan yang belum ditanggapi.', 'student_report_continued');
    }

    public function closeAfterTimeout(User $student, object $report): void
    {
        if ((int) $report->reporter_id !== (int) $student->id || $report->status !== 'unanswered') {
            abort(403);
        }
        DB::transaction(function () use ($student, $report) {
            $locked = DB::table('student_reports')->where('id', $report->id)->lockForUpdate()->first();
            if (!$locked || (int) $locked->reporter_id !== (int) $student->id || $locked->status !== 'unanswered') {
                abort(409, 'Laporan sudah diperbarui.');
            }
            DB::table('student_reports')->where('id', $locked->id)->update([
                'status' => 'closed',
                'response_deadline_at' => null,
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
            $this->releaseCurrentParticipants((int) $locked->id);
            $this->addStatusHistory((int) $locked->id, 'unanswered', 'closed', (int) $student->id, 'Siswa memilih menutup laporan.');
            $this->addSystemMessage((int) $locked->id, 'Siswa memilih menutup laporan.');
        });
    }

    public function resolve(User $actor, object $report, ?string $reason = null): void
    {
        if (!$this->canHandle($actor, $report)) {
            abort(403);
        }
        DB::transaction(function () use ($actor, $report, $reason) {
            $locked = DB::table('student_reports')->where('id', $report->id)->lockForUpdate()->first();
            if (!$locked || in_array($locked->status, self::TERMINAL_STATUSES, true)) {
                abort(409, 'Laporan sudah selesai atau ditutup.');
            }
            if (!$this->canHandle($actor, $locked)) {
                abort(403);
            }
            DB::table('student_reports')->where('id', $locked->id)->update([
                'status' => 'resolved',
                'response_deadline_at' => null,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);
            $this->releaseCurrentParticipants((int) $locked->id);
            $this->addStatusHistory((int) $locked->id, $locked->status, 'resolved', (int) $actor->id, $reason ?: 'Laporan dinyatakan selesai.');
            $this->addSystemMessage((int) $locked->id, $reason ? 'Laporan dinyatakan selesai: ' . $reason : 'Laporan dinyatakan selesai.');
        });
        Notify::send((int) $report->reporter_id, 'Laporan selesai ditangani', 'Petugas menyatakan laporan Anda selesai ditangani.', '/student/reports/' . $report->id, 'student_report_resolved', ['report_id' => $report->id]);
    }

    public function expireUnanswered(int $reportId): bool
    {
        $reporterId = null;
        $changed = DB::transaction(function () use ($reportId, &$reporterId) {
            $report = DB::table('student_reports')->where('id', $reportId)->lockForUpdate()->first();
            if (!$report || $report->status !== 'awaiting_response' || !$report->response_deadline_at || now()->lt($report->response_deadline_at)) {
                return false;
            }
            $reporterId = (int) $report->reporter_id;
            DB::table('student_reports')->where('id', $report->id)->update([
                'status' => 'unanswered',
                'response_deadline_at' => null,
                'unanswered_at' => now(),
                'updated_at' => now(),
            ]);
            $this->addStatusHistory((int) $report->id, 'awaiting_response', 'unanswered', null, 'Petugas belum menanggapi sampai batas waktu.');
            $this->addSystemMessage((int) $report->id, 'Batas waktu tanggapan terlewati. Siswa dapat melanjutkan atau menutup laporan.');

            return true;
        });

        if ($changed && $reporterId) {
            Notify::send($reporterId, 'Laporan belum ditanggapi', 'Petugas belum menanggapi laporan sampai batas waktu. Anda dapat melanjutkan atau menutupnya.', '/student/reports/' . $reportId, 'student_report_unanswered', ['report_id' => $reportId]);
        }

        return $changed;
    }

    public function noResponseDays(): int
    {
        $days = (int) DB::table('student_report_settings')->where('key', 'no_response_days')->value('value');
        return $days >= 1 && $days <= 30 ? $days : 7;
    }

    private function isAdmin(User $user): bool
    {
        if ($user->role !== 'admin') {
            return false;
        }
        return Gate::forUser($user)->allows('admin.access')
            && Gate::forUser($user)->allows('organization.report.view_sensitive');
    }

    private function hasClassRole(int $studentId, int $classId, string $roleCode): bool
    {
        if (!$classId) {
            return false;
        }
        if (DB::table('class_student_roles')->where('student_user_id', $studentId)->where('class_id', $classId)->where('role_type', $roleCode)->where('status', 'active')->exists()) {
            return true;
        }

        return DB::table('org_memberships as m')
            ->join('org_positions as p', 'p.id', '=', 'm.position_id')
            ->where('m.student_id', $studentId)
            ->where('m.class_id', $classId)
            ->where('p.code', $roleCode)
            ->where('m.status', 'active')
            ->where(fn ($query) => $query->whereNull('m.start_date')->orWhereDate('m.start_date', '<=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('m.end_date')->orWhereDate('m.end_date', '>=', now()->toDateString()))
            ->exists();
    }

    private function hasOrganizationPosition(object $report, int $studentId, string $positionCode): bool
    {
        return $report->organization_id && DB::table('school_organization_memberships')
            ->where('organization_id', $report->organization_id)
            ->where('student_id', $studentId)
            ->where('position_code', $positionCode)
            ->where('status', 'active')
            ->exists();
    }

    private function addCurrentParticipants(int $reportId, string $stage, array $userIds): void
    {
        foreach (array_unique(array_map('intval', $userIds)) as $userId) {
            DB::table('student_report_participants')->updateOrInsert(
                ['report_id' => $reportId, 'user_id' => $userId, 'stage' => $stage],
                [
                    'participant_type' => 'handler',
                    'is_current' => 1,
                    'invited_at' => now(),
                    'responded_at' => null,
                    'released_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    private function releaseCurrentParticipants(int $reportId): void
    {
        DB::table('student_report_participants')
            ->where('report_id', $reportId)
            ->where('is_current', 1)
            ->update(['is_current' => 0, 'released_at' => now(), 'updated_at' => now()]);
    }

    private function currentHandlerIds(int $reportId): array
    {
        return DB::table('student_report_participants')
            ->where('report_id', $reportId)
            ->where('is_current', 1)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function addStatusHistory(int $reportId, ?string $from, string $to, ?int $actorId, ?string $reason): void
    {
        DB::table('student_report_status_history')->insert([
            'report_id' => $reportId,
            'actor_id' => $actorId,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    private function addSystemMessage(int $reportId, string $body): void
    {
        $this->addMessage($reportId, null, 'system', $body);
    }

    private function addMessage(int $reportId, ?int $authorId, string $type, string $body): void
    {
        DB::table('student_report_messages')->insert([
            'report_id' => $reportId,
            'author_id' => $authorId,
            'message_type' => $type,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function notifyUsers(array $userIds, int $reportId, string $title, string $body, string $type): void
    {
        $users = DB::table('users')->whereIn('id', $userIds)->get(['id', 'role']);
        foreach (['student', 'teacher', 'admin'] as $role) {
            $ids = $users->where('role', $role)->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (!$ids) {
                continue;
            }
            $prefix = match ($role) {
                'student' => '/student/reports',
                'teacher' => '/teacher/student-reports',
                default => '/admin/student-reports',
            };
            Notify::sendMany($ids, $title, $body, $prefix . '/' . $reportId, $type, ['report_id' => $reportId]);
        }
    }
}
