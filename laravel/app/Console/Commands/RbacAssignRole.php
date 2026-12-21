<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class RbacAssignRole extends Command
{
    protected $signature = 'rbac:assign
        {identifier : Identifier akun (NIP/NIS/login)}
        {role : Kode peran, mis. super_admin, kepala_sekolah, wali_kelas}
        {--class= : ID kelas untuk peran berscope kelas (mis. wali_kelas)}
        {--expires= : Tanggal kedaluwarsa (YYYY-MM-DD HH:MM:SS)}';

    protected $description = 'Berikan peran RBAC ke sebuah akun (mis. menetapkan super_admin pertama).';

    public function handle(PermissionService $permissions): int
    {
        $user = User::where('identifier', $this->argument('identifier'))->first();
        if (! $user) {
            $this->error('Akun tidak ditemukan.');
            return self::FAILURE;
        }
        $classId = $this->option('class');
        try {
            $permissions->assign(
                $user,
                (string) $this->argument('role'),
                $classId ? 'class' : null,
                $classId ? (int) $classId : null,
                null,
                $this->option('expires') ?: null,
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info("Peran '{$this->argument('role')}' diberikan ke {$user->identifier} ({$user->full_name}).");

        return self::SUCCESS;
    }
}
