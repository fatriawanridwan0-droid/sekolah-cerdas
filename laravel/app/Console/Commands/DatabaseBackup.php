<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class DatabaseBackup extends Command
{
    protected $signature = 'db:backup {--keep=0 : Jumlah backup otomatis terbaru yang disimpan (0 = simpan semua)}';

    protected $description = 'Backup database MySQL ke folder backups tanpa menampilkan password.';

    public function handle(): int
    {
        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}");
        if (($cfg['driver'] ?? '') !== 'mysql') {
            $this->error('Backup hanya mendukung koneksi MySQL.');
            return self::FAILURE;
        }
        $dir = base_path('../backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $out = $dir.DIRECTORY_SEPARATOR.'sekolah_cerdas_auto_'.now()->format('YmdHis').'.sql';
        $dump = $this->resolveMysqldump();
        $args = [
            $dump,
            '--host='.($cfg['host'] ?? '127.0.0.1'),
            '--port='.($cfg['port'] ?? 3306),
            '--user='.($cfg['username'] ?? 'root'),
            '--single-transaction',
            '--routines',
            '--triggers',
            '--databases',
            $cfg['database'],
        ];
        $handle = fopen($out, 'wb');
        $process = new Process($args, base_path(), ['MYSQL_PWD' => (string) ($cfg['password'] ?? '')]);
        $process->setTimeout(600);
        try {
            $process->run(function ($type, $buffer) use ($handle) {
                if ($type === Process::OUT) {
                    fwrite($handle, $buffer);
                }
            });
            $ok = $process->isSuccessful();
        } finally {
            fclose($handle);
        }
        if (! $ok) {
            @unlink($out);
            $this->error('Backup gagal: '.substr($process->getErrorOutput(), 0, 500));
            return self::FAILURE;
        }
        $this->info("Backup database selesai: {$out} (".filesize($out).' byte)');

        $keep = (int) $this->option('keep');
        if ($keep > 0) {
            $files = glob($dir.DIRECTORY_SEPARATOR.'sekolah_cerdas_auto_*.sql') ?: [];
            rsort($files);
            foreach (array_slice($files, $keep) as $old) {
                @unlink($old);
                $this->line('Hapus backup otomatis lama: '.basename($old));
            }
        }
        return self::SUCCESS;
    }

    private function resolveMysqldump(): string
    {
        $candidates = array_filter([
            config('database.mysqldump_path'),
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
        ]);
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        return 'mysqldump';
    }
}
