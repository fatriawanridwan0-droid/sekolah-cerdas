<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FinancialTransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $transactions = [
            // PEMASUKAN (Income)
            [
                'type' => 'pemasukan',
                'sub_type' => 'spp',
                'amount' => 500000,
                'description' => 'SPP Bulan Januari Kelas 10 IPA',
                'student_id' => 1,
                'class_id' => 1,
                'academic_year_id' => 1,
                'user_id' => 1,
            ],
            [
                'type' => 'pemasukan',
                'sub_type' => 'spp',
                'amount' => 450000,
                'description' => 'SPP Bulan Januari Kelas 11 IPS',
                'student_id' => 2,
                'class_id' => 2,
                'academic_year_id' => 1,
                'user_id' => 1,
            ],
            [
                'type' => 'pemasukan',
                'sub_type' => 'uang_libur',
                'amount' => 100000,
                'description' => 'Uang Libur Tahun Ajaran 2023/2024',
                'student_id' => null,
                'class_id' => null,
                'academic_year_id' => 1,
                'user_id' => 1,
            ],
            [
                'type' => 'pemasukan',
                'sub_type' => 'spp',
                'amount' => 600000,
                'description' => 'SPP Bulan Februari XL - IPA',
                'student_id' => 3,
                'class_id' => 3,
                'academic_year_id' => 2,
                'user_id' => 1,
            ],
            // PENGELUARAN (Outcome)
            [
                'type' => 'pengeluaran',
                'sub_type' => 'gaji',
                'amount' => 15000000,
                'description' => 'Gaji Guru Bulan Januari',
                'student_id' => null,
                'class_id' => null,
                'academic_year_id' => 1,
                'user_id' => 1,
            ],
            [
                'type' => 'pengeluaran',
                'sub_type' => 'alat_kamar',
                'amount' => 2500000,
                'description' => 'Perbaikan Keran Ruang Pelajaran',
                'student_id' => null,
                'class_id' => null,
                'academic_year_id' => 1,
                'user_id' => 1,
            ],
            [
                'type' => 'pengeluaran',
                'sub_type' => 'bon',
                'amount' => 1000000,
                'description' => 'THR Pegawai Tahun Baru',
                'student_id' => null,
                'class_id' => null,
                'academic_year_id' => 1,
                'user_id' => 1,
            ],
        ];

        foreach ($transactions as $transaction) {
            DB::table('financial_transactions')->insert([
                'type' => $transaction['type'],
                'sub_type' => $transaction['sub_type'],
                'amount' => $transaction['amount'],
                'description' => $transaction['description'],
                'student_id' => $transaction['student_id'],
                'class_id' => $transaction['class_id'],
                'academic_year_id' => $transaction['academic_year_id'],
                'user_id' => $transaction['user_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}