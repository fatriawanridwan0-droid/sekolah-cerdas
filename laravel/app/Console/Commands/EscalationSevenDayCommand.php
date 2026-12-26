<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Support\OrgService;
use App\Support\OrgException;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EscalationSevenDayCommand extends Command
{
    protected $signature = 'org:escalation-seven-day';
    protected $description = 'Eskalasi 7 hari: cek jabatan yang perlu escalation dan kirim notifikasi ke level berikutnya';

    public function handle(): int
    {
        $now = now();
        $sevenDaysAgo = $now->copy()->subDays(7);

        // Ambil semua keanggotaan aktif yang berusia >= 7 hari
        $memberships = DB::table('org_memberships as m')
            ->where('m.status', 'active')
            ->where('m.created_at', '<', $sevenDaysAgo)
            ->leftJoin('users as u', 'm.student_id', 'u.id')
            ->select('m.id', 'm.position_id', 'm.class_id', 'm.student_id', 'm.created_at', 'u.full_name', 'u.role')
            ->get();

        $escalated = 0;
        $notified = 0;

        foreach ($memberships as $m) {
            $positionId = (int) $m->position_id;
            $classId = (int) $m->class_id;
            $studentId = (int) $m->student_id;

            // Dapatkan info posisi
            $position = DB::table('org_positions')->where('id', $positionId)->first();
            if (!$position) {
                continue;
            }

            // Cek apakah ada user dengan role escalation di kelas ini
            $homeroomTeacher = DB::table('users')
                ->where('id', $m->student_id)
                ->whereIn('role', ['guru', 'guru_bk', 'wakil_kepala_sekolah', 'kepala_sekolah'])
                ->first();

            if (!$homeroomTeacher) {
                // Tidak ada guru wali, lanjutkan escalation ke level berikutnya
                // Cari user role yang sesuai di kelas ini
                $adminOrHomeroom = DB::table('users as u2')
                    ->where('u2.id', '!=', $studentId)
                    ->whereIn('u2.role', ['kepala_sekolah', 'wakil_kepala_sekolah', 'guru_bk'])
                    ->whereExists(function ($query) use ($classId) {
                        $query->from('org_class_positions as ocp')
                            ->where('ocp.class_id', $classId)
                            ->where('ocp.position_id', OrgService::positionCatalog()['ketua_kelas'])
                            ->where('ocp.is_active', true);
                    })
                    ->first();

                if ($adminOrHomeroom) {
                    // Kirim escalation ke level berikutnya
                    $nextRole = $this->getNextEscalationRole($adminOrHomeroom->role);
                    if ($nextRole) {
                        try {
                            Notify::send((int) $adminOrHomeroom->id, 'Eskalasi Jabatan',
                                "Jabatan {$position->name} untuk kelas ini telah mencapai batas 7 hari.
                                Silakan verifikasi atau ganti pemegang jabatan. Role tujuan: {$nextRole}.",
                                '/organization/class/{$classId}/detail', 'escalation',
                                ['membership_id' => $m->id, 'position_id' => $positionId, 'student_id' => $studentId, 'next_role' => $nextRole]);
                            $notified++;
                        } catch (\Exception $e) {
                            Log::warning('escalation_notify_failed', ['error' => $e->getMessage(), 'membership_id' => $m->id]);
                        }
                    }
                    $escalated++;
                }
                // Jika tidak ada user role appropriate, catat saja dan lanjut
                continue;
            }

            // Jika ada guru wali, cek apakah sudah melewati 7 hari
            // dan kirim notifikasi jika perlu
            $this->info("Membership {$m->id}: {$position->name} kelas {$classId} untuk siswa {$studentId} sudah melewati 7 hari");
            $escalated++;
        }

        $this->info("Eskalasi selesai: {$escalated} membership dicek, {$notified} notifikasi dikirim");

        return self::SUCCESS;
    }

    private function getNextEscalationRole(string $currentRole): ?string
    {
        $map = [
            'guru' => 'guru_bk',
            'guru_bk' => 'wakil_kepala_sekolah',
            'wakil_kepala_sekolah' => 'kepala_sekolah',
            'kepala_sekolah' => null,
        ];
        return $map[$currentRole] ?? null;
    }
}