<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CleanupUjiArtifacts extends Command
{
    protected $signature = 'db:cleanup-uji {--apply : Hapus artefak uji (default hanya pratinjau/dry-run)}';

    protected $description = 'Membersihkan artefak uji UJI-* / [UJI-*] dengan arsip JSON dan audit log.';

    private array $counts = [];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $stamp = now()->format('YmdHis');
        $disk = Storage::disk('uploads');
        $backupDir = base_path('../backups');
        if (! is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        DB::beginTransaction();
        try {
            $archive = $this->collect();
            $counts = array_map('count', $archive['deletedArtifacts']);
            $this->line('MODE='.($apply ? 'APPLY' : 'DRY-RUN'));
            $this->line('COUNTS='.json_encode($counts));
            $this->line('FILES='.json_encode(array_map(fn ($f) => ['name' => $f['name'], 'reason' => $f['reason'], 'missing' => $f['missing'] ?? false], $archive['deletedArtifacts']['files'])));
            if (! $apply) {
                DB::rollBack();
                return self::SUCCESS;
            }

            $archivePath = $backupDir.DIRECTORY_SEPARATOR."uji-artifacts-archive-{$stamp}.json";
            file_put_contents($archivePath, json_encode($archive, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $deleted = $this->deleteArtifacts($archive['deletedArtifacts']);

            $removedFiles = 0;
            foreach ($archive['deletedArtifacts']['files'] as $file) {
                if ($disk->exists($file['name'])) {
                    $disk->delete($file['name']);
                    $removedFiles++;
                }
            }
            $deleted['files'] = $removedFiles;

            DB::table('audit_logs')->insert([
                'actor_id' => null, 'event_type' => 'maintenance.uji_artifacts_cleanup',
                'entity_type' => 'maintenance', 'entity_id' => null,
                'details' => json_encode(['archive' => basename($archivePath), 'counts' => $deleted]),
                'ip_address' => null,
            ]);
            DB::commit();

            $logPath = $backupDir.DIRECTORY_SEPARATOR."cleanup-uji-artifacts-{$stamp}.txt";
            $lines = [
                'CLEANUP ARTEFAK UJI - '.now()->toIso8601String(),
                'MODE=APPLY',
                'ARCHIVE='.$archivePath,
                'COUNTS='.json_encode($deleted),
                '',
            ];
            foreach ($deleted as $key => $value) {
                $lines[] = "DELETED {$key}: {$value}";
            }
            file_put_contents($logPath, implode("\n", $lines));
            $this->line('ARCHIVE='.$archivePath);
            $this->line('LOG='.$logPath);
            $this->line('DELETED='.json_encode($deleted));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('CLEANUP_ERROR: '.$e->getMessage());
            return self::FAILURE;
        }
    }

    private function inClause(array $ids): string
    {
        return implode(',', array_fill(0, count($ids), '?'));
    }

    private function ids(array $rows): array
    {
        return array_map(fn ($r) => (int) $r->id, $rows);
    }

    private function collect(): array
    {
        $uploadDir = Storage::disk('uploads')->path('');
        // 1. Akun uji
        $ujiUsers = DB::select("SELECT * FROM users WHERE identifier LIKE 'UJI-%' ORDER BY id FOR UPDATE");
        $userIds = $this->ids($ujiUsers);
        $userIn = $userIds ? $this->inClause($userIds) : null;

        // 2. Daftar induk uji
        $registry = $userIds
            ? DB::select("SELECT * FROM student_registry WHERE student_number LIKE 'UJI-%' OR claimed_user_id IN ({$userIn}) ORDER BY id FOR UPDATE", $userIds)
            : DB::select("SELECT * FROM student_registry WHERE student_number LIKE 'UJI-%' ORDER BY id FOR UPDATE");
        $registryIds = $this->ids($registry);

        // 3. Tahun ajaran uji (pola lama + pola uji Laravel seperti UJI-PA-...)
        $years = DB::select("SELECT * FROM academic_years WHERE name LIKE '2027/2028%' OR name LIKE 'UJI-%' ORDER BY id FOR UPDATE");
        $yearIds = $this->ids($years);

        // 4. Kelas uji
        $classes = $yearIds
            ? DB::select('SELECT * FROM classes WHERE academic_year_id IN ('.$this->inClause($yearIds).') ORDER BY id FOR UPDATE', $yearIds)
            : DB::select('SELECT * FROM classes WHERE 1=0');
        $classIds = $this->ids($classes);

        // 5. Mata pelajaran uji
        $subjects = DB::select("SELECT * FROM subjects WHERE code LIKE 'SENI-%' OR code LIKE 'LRV%' OR code LIKE 'HPS-%' ORDER BY id FOR UPDATE");
        $subjectIds = $this->ids($subjects);

        // 6. Penugasan guru uji
        $conditions = [];
        $params = [];
        if ($subjectIds) { $conditions[] = 'subject_id IN ('.$this->inClause($subjectIds).')'; $params = array_merge($params, $subjectIds); }
        if ($classIds) { $conditions[] = 'class_id IN ('.$this->inClause($classIds).')'; $params = array_merge($params, $classIds); }
        if ($userIds) { $conditions[] = 'teacher_id IN ('.$this->inClause($userIds).')'; $params = array_merge($params, $userIds); }
        $teaching = $conditions
            ? DB::select('SELECT * FROM teaching_assignments WHERE '.implode(' OR ', $conditions).' ORDER BY id FOR UPDATE', $params)
            : DB::select('SELECT * FROM teaching_assignments WHERE 1=0');
        $taIds = $this->ids($teaching);

        // 7. Jadwal uji
        $timetable = $taIds
            ? DB::select('SELECT * FROM timetable WHERE teaching_assignment_id IN ('.$this->inClause($taIds).') ORDER BY id FOR UPDATE', $taIds)
            : DB::select('SELECT * FROM timetable WHERE 1=0');
        $timetableIds = $this->ids($timetable);

        // 8. Tugas uji
        $conditions = ["title LIKE '[UJI-%'"];
        $params = [];
        if ($classIds) { $conditions[] = 'class_id IN ('.$this->inClause($classIds).')'; $params = array_merge($params, $classIds); }
        if ($subjectIds) { $conditions[] = 'subject_id IN ('.$this->inClause($subjectIds).')'; $params = array_merge($params, $subjectIds); }
        if ($userIds) { $conditions[] = 'teacher_id IN ('.$this->inClause($userIds).')'; $params = array_merge($params, $userIds); }
        $assignments = DB::select('SELECT * FROM assignments WHERE '.implode(' OR ', $conditions).' ORDER BY id FOR UPDATE', $params);
        $assignmentIds = $this->ids($assignments);

        // 9. Pengumpulan uji
        $conditions = [];
        $params = [];
        if ($assignmentIds) { $conditions[] = 'assignment_id IN ('.$this->inClause($assignmentIds).')'; $params = array_merge($params, $assignmentIds); }
        if ($userIds) { $conditions[] = 'student_id IN ('.$this->inClause($userIds).')'; $params = array_merge($params, $userIds); }
        $submissions = $conditions
            ? DB::select('SELECT * FROM assignment_submissions WHERE '.implode(' OR ', $conditions).' ORDER BY id FOR UPDATE', $params)
            : DB::select('SELECT * FROM assignment_submissions WHERE 1=0');
        $submissionIds = $this->ids($submissions);
        $submissionVersions = [];
        if ($submissionIds) {
            $submissionVersions = DB::select('SELECT * FROM assignment_submission_versions WHERE submission_id IN ('.$this->inClause($submissionIds).') ORDER BY id FOR UPDATE', $submissionIds);
        }

        // 10. Nilai uji
        $conditions = ["title LIKE '[UJI-%'"];
        $params = [];
        if ($classIds) { $conditions[] = 'class_id IN ('.$this->inClause($classIds).')'; $params = array_merge($params, $classIds); }
        if ($subjectIds) { $conditions[] = 'subject_id IN ('.$this->inClause($subjectIds).')'; $params = array_merge($params, $subjectIds); }
        if ($userIds) { $conditions[] = 'student_id IN ('.$this->inClause($userIds).')'; $params = array_merge($params, $userIds); }
        $grades = DB::select('SELECT * FROM grades WHERE '.implode(' OR ', $conditions).' ORDER BY id FOR UPDATE', $params);
        $gradeIds = $this->ids($grades);

        // 11. Absensi uji
        $conditions = ["notes LIKE 'Uji %'"];
        $params = [];
        if ($classIds) { $conditions[] = 'class_id IN ('.$this->inClause($classIds).')'; $params = array_merge($params, $classIds); }
        if ($subjectIds) { $conditions[] = 'subject_id IN ('.$this->inClause($subjectIds).')'; $params = array_merge($params, $subjectIds); }
        if ($userIds) { $conditions[] = 'teacher_id IN ('.$this->inClause($userIds).')'; $params = array_merge($params, $userIds); }
        $attSessions = DB::select('SELECT * FROM attendance_sessions WHERE '.implode(' OR ', $conditions).' ORDER BY id FOR UPDATE', $params);
        $attSessionIds = $this->ids($attSessions);
        $attRecords = $attSessionIds
            ? DB::select('SELECT * FROM attendance_records WHERE session_id IN ('.$this->inClause($attSessionIds).') ORDER BY id FOR UPDATE', $attSessionIds)
            : DB::select('SELECT * FROM attendance_records WHERE 1=0');

        // 12. Pengumuman uji
        $conditions = ["title LIKE '[UJI-%'"];
        $params = [];
        if ($classIds) { $conditions[] = 'class_id IN ('.$this->inClause($classIds).')'; $params = array_merge($params, $classIds); }
        if ($userIds) { $conditions[] = 'created_by IN ('.$this->inClause($userIds).')'; $params = array_merge($params, $userIds); }
        $announcements = DB::select('SELECT * FROM announcements WHERE '.implode(' OR ', $conditions).' ORDER BY id FOR UPDATE', $params);

        // 13. Token reset password uji
        $tokens = $userIds
            ? DB::select('SELECT * FROM password_reset_tokens WHERE user_id IN ('.$this->inClause($userIds).') ORDER BY id FOR UPDATE', $userIds)
            : DB::select('SELECT * FROM password_reset_tokens WHERE 1=0');

        // 14. Sesi login uji (Node user_sessions + Laravel sessions)
        $ujiSessions = [];
        if (Schema::hasTable('user_sessions')) {
            foreach (DB::select('SELECT session_id, expires, data FROM user_sessions') as $row) {
                $parsed = json_decode((string) $row->data, true);
                if (str_starts_with((string) ($parsed['user']['identifier'] ?? ''), 'UJI-')) {
                    $ujiSessions[] = ['session_id' => $row->session_id, 'expires' => $row->expires];
                }
            }
        }
        $laravelSessionIds = [];
        if (Schema::hasTable('sessions') && $userIds) {
            $laravelSessionIds = array_map(fn ($r) => $r->id, DB::select('SELECT id FROM sessions WHERE user_id IN ('.$this->inClause($userIds).')', $userIds));
        }

        // 15. File upload
        $referenced = [];
        foreach (DB::select('SELECT stored_file_name FROM assignment_submissions WHERE stored_file_name IS NOT NULL') as $row) {
            $referenced[$row->stored_file_name] = true;
        }
        if (Schema::hasTable('assignment_submission_versions')) {
            foreach (DB::select('SELECT stored_file_name FROM assignment_submission_versions WHERE stored_file_name IS NOT NULL') as $row) {
                $referenced[$row->stored_file_name] = true;
            }
        }
        $diskFiles = is_dir($uploadDir) ? array_values(array_filter(scandir($uploadDir), fn ($n) => $n !== '.' && $n !== '..' && $n !== '.gitkeep' && is_file($uploadDir.DIRECTORY_SEPARATOR.$n))) : [];
        $preExistingOrphans = array_values(array_filter($diskFiles, fn ($name) => ! isset($referenced[$name])));
        $submissionFiles = array_values(array_filter(array_map(fn ($r) => $r->stored_file_name, $submissions)));
        $versionFiles = array_values(array_filter(array_map(fn ($r) => $r->stored_file_name, $submissionVersions)));
        $testFiles = array_values(array_unique(array_merge($submissionFiles, $versionFiles, $preExistingOrphans)));
        $fileArchive = [];
        foreach ($testFiles as $name) {
            $full = $uploadDir.DIRECTORY_SEPARATOR.$name;
            if (! is_file($full)) {
                $fileArchive[] = ['name' => $name, 'missing' => true];
                continue;
            }
            $fileArchive[] = [
                'name' => $name,
                'bytes' => filesize($full),
                'sha256' => hash_file('sha256', $full),
                'mtime' => date('c', filemtime($full)),
                'reason' => in_array($name, $submissionFiles, true) || in_array($name, $versionFiles, true) ? 'lampiran submission UJI' : 'orphan (tidak tercatat di DB)',
            ];
        }

        return [
            'archivedAt' => now()->toIso8601String(),
            'note' => 'ARSIP LOKAL RAHASIA - berisi data uji yang dihapus dari DB. Jangan dibagikan.',
            'deletedArtifacts' => [
                'users' => $ujiUsers,
                'student_registry' => $registry,
                'password_reset_tokens' => $tokens,
                'user_sessions' => $ujiSessions,
                'laravel_sessions' => $laravelSessionIds,
                'academic_years' => $years,
                'classes' => $classes,
                'subjects' => $subjects,
                'teaching_assignments' => $teaching,
                'timetable' => $timetable,
                'assignments' => $assignments,
                'assignment_submissions' => $submissions,
                'assignment_submission_versions' => $submissionVersions,
                'grades' => $grades,
                'attendance_sessions' => $attSessions,
                'attendance_records' => $attRecords,
                'announcements' => $announcements,
                'files' => $fileArchive,
            ],
        ];
    }

    private function deleteArtifacts(array $artifacts): array
    {
        $deleted = [];
        $delete = function (string $table, array $rows) use (&$deleted) {
            $ids = $this->ids($rows);
            if (! $ids) {
                $deleted[$table] = 0;
                return;
            }
            $deleted[$table] = DB::delete('DELETE FROM '.$table.' WHERE id IN ('.$this->inClause($ids).')', $ids);
        };

        // Versi pengumpulan dihapus eksplisit agar urutan jelas (FK juga cascade).
        $delete('assignment_submission_versions', $artifacts['assignment_submission_versions']);
        $delete('assignment_submissions', $artifacts['assignment_submissions']);
        $delete('grades', $artifacts['grades']);
        $delete('attendance_records', $artifacts['attendance_records']);
        $delete('attendance_sessions', $artifacts['attendance_sessions']);
        $delete('announcements', $artifacts['announcements']);
        $delete('assignments', $artifacts['assignments']);
        $delete('timetable', $artifacts['timetable']);
        $delete('teaching_assignments', $artifacts['teaching_assignments']);
        $delete('classes', $artifacts['classes']);
        $delete('subjects', $artifacts['subjects']);
        $delete('student_registry', $artifacts['student_registry']);

        $deleted['user_sessions'] = 0;
        if ($artifacts['user_sessions'] && Schema::hasTable('user_sessions')) {
            $sessionIds = array_map(fn ($r) => $r['session_id'], $artifacts['user_sessions']);
            $deleted['user_sessions'] = DB::delete('DELETE FROM user_sessions WHERE session_id IN ('.$this->inClause($sessionIds).')', $sessionIds);
        }
        $deleted['laravel_sessions'] = 0;
        if ($artifacts['laravel_sessions'] && Schema::hasTable('sessions')) {
            $deleted['laravel_sessions'] = DB::delete('DELETE FROM sessions WHERE id IN ('.$this->inClause($artifacts['laravel_sessions']).')', $artifacts['laravel_sessions']);
        }

        $delete('password_reset_tokens', $artifacts['password_reset_tokens']);
        $delete('users', $artifacts['users']);
        $delete('academic_years', $artifacts['academic_years']);

        return $deleted;
    }
}
