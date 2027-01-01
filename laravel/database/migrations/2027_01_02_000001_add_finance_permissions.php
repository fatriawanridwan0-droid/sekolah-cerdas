<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissions = [
            ['finance.transactions.view', 'Lihat transaksi keuangan', 'finance', false],
            ['finance.transactions.create', 'Tambah transaksi keuangan', 'finance', false],
            ['finance.transactions.update', 'Edit transaksi keuangan', 'finance', false],
            ['finance.transactions.delete', 'Hapus transaksi keuangan', 'finance', false],
            ['finance.summary.view', 'Lihat laporan keuangan', 'finance', false],
        ];

        foreach ($permissions as [$code, $name, $module, $superOnly]) {
            DB::table('permissions')->updateOrInsert(
                ['code' => $code],
                [
                    'name' => $name,
                    'module' => $module,
                    'is_super_only' => $superOnly,
                    'updated_at' => now(),
                    'created_at' => DB::table('permissions')->where('code', $code)->value('created_at') ?? now(),
                ]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        DB::table('permissions')->whereIn('code', [
            'finance.transactions.view',
            'finance.transactions.create',
            'finance.transactions.update',
            'finance.transactions.delete',
            'finance.summary.view',
        ])->delete();
    }
};
