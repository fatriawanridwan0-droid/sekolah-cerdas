<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Notify;
use App\Support\OrgService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DutyScheduleController extends Controller
{
    private const WEEKDAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
    ];

    public function teacherIndex(Request $request)
    {
        $classes = OrgService::homeroomClasses((int) $request->user()->id);
        $classId = (int) $request->query('class_id', 0);
        if ($classId === 0 && $classes->isNotEmpty()) {
            $classId = (int) $classes->first()->id;
        }
        $class = $classId ? $classes->firstWhere('id', $classId) : null;
        if ($classId && !$class) {
            abort(DB::table('classes')->where('id', $classId)->exists() ? 403 : 404);
        }

        $students = $class
            ? DB::table('users')->where('role', 'student')->where('class_id', $classId)->where('is_active', 1)->orderBy('full_name')->get(['id', 'identifier', 'full_name'])
            : collect();
        $activeSchedule = $class ? $this->latestSchedule($classId, 'published') : null;
        $pendingSchedules = $class
            ? DB::table('class_duty_schedules')->where('class_id', $classId)->where('status', 'pending')->orderBy('created_at')->get()
            : collect();
        $pendingSchedules = $pendingSchedules->map(fn ($schedule) => [
            'schedule' => $schedule,
            'days' => $this->scheduleAssignments((int) $schedule->id),
        ]);

        return view('teacher.duty-schedules', [
            'activeSchedule' => $activeSchedule,
            'class' => $class,
            'classes' => $classes,
            'classId' => $classId,
            'pendingSchedules' => $pendingSchedules,
            'students' => $students,
            'weekdays' => self::WEEKDAYS,
        ]);
    }

    public function studentIndex(Request $request)
    {
        $user = $request->user();
        $classId = (int) ($user->class_id ?? 0);
        $class = $classId ? DB::table('classes')->where('id', $classId)->first() : null;
        $isSecretary = $classId > 0 && OrgService::hasActiveMembership((int) $user->id, $classId, 'sekretaris');
        $activeSchedule = $class ? $this->latestSchedule($classId, 'published') : null;
        $pendingSchedule = $class && $isSecretary
            ? DB::table('class_duty_schedules')->where('class_id', $classId)->where('status', 'pending')->where('created_by', $user->id)->latest('id')->first()
            : null;

        return view('student.duty-schedule', [
            'activeSchedule' => $activeSchedule,
            'class' => $class,
            'isSecretary' => $isSecretary,
            'pendingSchedule' => $pendingSchedule,
            'students' => $class
                ? DB::table('users')->where('role', 'student')->where('class_id', $classId)->where('is_active', 1)->orderBy('full_name')->get(['id', 'identifier', 'full_name'])
                : collect(),
            'weekdays' => self::WEEKDAYS,
        ]);
    }

    public function storeTeacher(Request $request)
    {
        $classId = (int) $request->input('class_id');
        if (!OrgService::isHomeroom((int) $request->user()->id, $classId)) {
            abort(403);
        }
        $scheduleId = $this->saveSchedule($request, $classId, 'published');
        if (!$scheduleId) {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Jadwal piket ini sudah tersimpan.']);
        }

        Audit::log($request, 'class_duty_schedule.published_by_teacher', 'class_duty_schedule', $scheduleId, ['class_id' => $classId]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Jadwal piket mingguan berhasil diterbitkan.']);
    }

    public function storeStudent(Request $request)
    {
        $user = $request->user();
        $classId = (int) ($user->class_id ?? 0);
        if (!$classId || !OrgService::hasActiveMembership((int) $user->id, $classId, 'sekretaris')) {
            abort(403, 'Hanya sekretaris kelas aktif yang dapat mengajukan jadwal piket.');
        }
        $scheduleId = $this->saveSchedule($request, $classId, 'pending');
        if (!$scheduleId) {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Jadwal piket ini sudah tersimpan.']);
        }

        $class = DB::table('classes')->where('id', $classId)->first();
        $teacherIds = DB::table('class_teacher_access')
            ->where('class_id', $classId)
            ->where('status', 'accepted')
            ->pluck('teacher_id')
            ->map(fn ($teacherId) => (int) $teacherId)
            ->all();
        if ($class && $class->homeroom_teacher_id) {
            $teacherIds[] = (int) $class->homeroom_teacher_id;
        }
        Notify::sendMany(
            array_values(array_unique($teacherIds)),
            'Jadwal piket menunggu persetujuan',
            $user->full_name . ' mengajukan jadwal piket mingguan untuk kelas ' . ($class->name ?? '') . '.',
            '/teacher/duty-schedules?class_id=' . $classId,
            'duty_schedule_review',
            ['class_id' => $classId, 'schedule_id' => $scheduleId]
        );
        Audit::log($request, 'class_duty_schedule.proposed', 'class_duty_schedule', $scheduleId, ['class_id' => $classId]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Usulan jadwal piket dikirim ke wali kelas untuk disetujui.']);
    }

    public function approve(Request $request, $id)
    {
        $schedule = DB::table('class_duty_schedules')->where('id', (int) $id)->first();
        if (!$schedule) {
            abort(404);
        }
        $this->authorizeTeacherClass($request, (int) $schedule->class_id);

        DB::transaction(function () use ($schedule, $request) {
            $lockedSchedule = DB::table('class_duty_schedules')->where('id', $schedule->id)->lockForUpdate()->first();
            if (!$lockedSchedule || $lockedSchedule->status !== 'pending') {
                abort(409, 'Usulan jadwal ini sudah diproses.');
            }
            DB::table('class_duty_schedules')->where('class_id', $schedule->class_id)->where('status', 'published')->update([
                'status' => 'superseded',
                'updated_at' => now(),
            ]);
            DB::table('class_duty_schedules')->where('id', $schedule->id)->update([
                'status' => 'published',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('class_duty_schedules')->where('class_id', $schedule->class_id)->where('status', 'pending')->where('id', '!=', $schedule->id)->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $submitterId = (int) $schedule->created_by;
        if ($submitterId !== (int) $request->user()->id) {
            Notify::send($submitterId, 'Jadwal piket disetujui', 'Jadwal piket kelas telah disetujui dan diterbitkan.', '/student/duty-schedule', 'duty_schedule_approved', ['schedule_id' => $schedule->id]);
        }
        Audit::log($request, 'class_duty_schedule.approved', 'class_duty_schedule', $schedule->id, ['class_id' => $schedule->class_id]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Jadwal piket disetujui dan diterbitkan.']);
    }

    public function reject(Request $request, $id)
    {
        $schedule = DB::table('class_duty_schedules')->where('id', (int) $id)->first();
        if (!$schedule) {
            abort(404);
        }
        $this->authorizeTeacherClass($request, (int) $schedule->class_id);
        $updated = DB::table('class_duty_schedules')->where('id', $schedule->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        if (!$updated) {
            abort(409, 'Usulan jadwal ini sudah diproses.');
        }

        Notify::send((int) $schedule->created_by, 'Jadwal piket ditolak', 'Usulan jadwal piket perlu diperbaiki sebelum dapat diterbitkan.', '/student/duty-schedule', 'duty_schedule_rejected', ['schedule_id' => $schedule->id]);
        Audit::log($request, 'class_duty_schedule.rejected', 'class_duty_schedule', $schedule->id, ['class_id' => $schedule->class_id]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Usulan jadwal piket ditolak.']);
    }

    private function saveSchedule(Request $request, int $classId, string $status): ?int
    {
        $data = $request->validate([
            'assignments' => ['required', 'array'],
            'assignments.*' => ['array'],
            'assignments.*.*' => ['required', 'integer'],
        ]);
        $assignments = [];
        foreach (array_keys(self::WEEKDAYS) as $day) {
            if (empty($data['assignments'][$day])) {
                throw ValidationException::withMessages([
                    "assignments.{$day}" => 'Pilih setidaknya satu siswa untuk setiap hari kerja.',
                ]);
            }
        }
        foreach ($data['assignments'] as $day => $studentIds) {
            $day = (int) $day;
            if (!array_key_exists($day, self::WEEKDAYS)) {
                throw ValidationException::withMessages(['assignments' => 'Pilih hari kerja Senin sampai Jumat.']);
            }
            $studentIds = array_map('intval', $studentIds);
            if (count($studentIds) !== count(array_unique($studentIds))) {
                throw ValidationException::withMessages(['assignments' => 'Siswa yang sama tidak boleh dipilih dua kali pada hari yang sama.']);
            }
            foreach ($studentIds as $studentId) {
                $assignments[] = ['day_of_week' => $day, 'student_id' => $studentId];
            }
        }
        if (!$assignments) {
            throw ValidationException::withMessages(['assignments' => 'Pilih setidaknya satu siswa untuk jadwal piket.']);
        }

        $validStudentIds = DB::table('users')
            ->where('role', 'student')
            ->where('class_id', $classId)
            ->where('is_active', 1)
            ->whereIn('id', array_unique(array_column($assignments, 'student_id')))
            ->pluck('id')
            ->map(fn ($studentId) => (int) $studentId)
            ->all();
        if (count($validStudentIds) !== count(array_unique(array_column($assignments, 'student_id')))) {
            throw ValidationException::withMessages(['assignments' => 'Jadwal hanya boleh berisi siswa aktif di kelas ini.']);
        }

        return DB::transaction(function () use ($request, $classId, $status, $assignments) {
            if ($status === 'published') {
                DB::table('class_duty_schedules')->where('class_id', $classId)->where('status', 'published')->update([
                    'status' => 'superseded',
                    'updated_at' => now(),
                ]);
            }
            $scheduleId = DB::table('class_duty_schedules')->insertGetId([
                'class_id' => $classId,
                'status' => $status,
                'created_by' => $request->user()->id,
                'reviewed_by' => $status === 'published' ? $request->user()->id : null,
                'reviewed_at' => $status === 'published' ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($assignments as $assignment) {
                DB::table('class_duty_assignments')->insert([
                    'schedule_id' => $scheduleId,
                    'day_of_week' => $assignment['day_of_week'],
                    'student_id' => $assignment['student_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $scheduleId;
        });
    }

    private function authorizeTeacherClass(Request $request, int $classId): void
    {
        if ($request->user()->role !== 'admin' && !OrgService::isHomeroom((int) $request->user()->id, $classId)) {
            abort(403);
        }
    }

    private function latestSchedule(int $classId, string $status): ?array
    {
        $schedule = DB::table('class_duty_schedules')
            ->where('class_id', $classId)
            ->where('status', $status)
            ->latest('id')
            ->first();

        return $schedule ? [
            'schedule' => $schedule,
            'days' => $this->scheduleAssignments((int) $schedule->id),
        ] : null;
    }

    private function scheduleAssignments(int $scheduleId)
    {
        return DB::table('class_duty_assignments as a')
            ->join('users as u', 'u.id', '=', 'a.student_id')
            ->where('a.schedule_id', $scheduleId)
            ->orderBy('a.day_of_week')
            ->orderBy('u.full_name')
            ->get(['a.day_of_week', 'u.identifier', 'u.full_name'])
            ->groupBy('day_of_week');
    }
}
