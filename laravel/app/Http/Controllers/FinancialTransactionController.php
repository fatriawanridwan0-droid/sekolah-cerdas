<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FinancialTransaction;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;

class FinancialTransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        Gate::authorize('finance.transactions.view');
        $query = FinancialTransaction::query();

        if ($request->filled('tahun')) {
            $query->where('academic_year_id', $request->tahun);
        }
        if ($request->filled('jenis')) {
            $query->where('type', $request->jenis);
        }
        if ($request->filled('sub_type')) {
            $query->where('sub_type', $request->sub_type);
        }
        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->filled('jurusan_id')) {
            $query->where('jurusan_id', $request->jurusan_id);
        }

        $transactions = $query->with(['user', 'student', 'class', 'academicYear'])->latest('created_at')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('finance.transactions.create');
        $validated = $request->validate([
            'type' => 'required|in:pemasukan,pengeluaran',
            'sub_type' => 'nullable|in:spp,uang_kelas,uang_sekretaris,uang_libur,gaji,bon,alat_kamar,pendingin,lainnya',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'student_id' => 'nullable|integer|exists:users,id',
            'class_id' => 'nullable|integer|exists:classes,id',
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $validated['user_id'] = $request->user()->id;

        $duplicate = FinancialTransaction::where('type', $validated['type'])
            ->where('sub_type', $validated['sub_type'] ?? null)
            ->where('amount', $validated['amount'])
            ->where('description', $validated['description'])
            ->where('student_id', $validated['student_id'] ?? null)
            ->where('class_id', $validated['class_id'] ?? null)
            ->where('academic_year_id', $validated['academic_year_id'] ?? null)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();
        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi serupa tercatat dalam 5 menit terakhir.',
            ], 422);
        }

        $transaction = FinancialTransaction::create($validated);
        Audit::log($request, 'finance.transaction_created', 'financial_transaction', $transaction->id, [
            'type' => $transaction->type,
            'amount' => $transaction->amount,
            'student_id' => $transaction->student_id,
            'class_id' => $transaction->class_id,
            'academic_year_id' => $transaction->academic_year_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi keuangan berhasil dicatat',
            'data' => $transaction,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(FinancialTransaction $transaction)
    {
        Gate::authorize('finance.transactions.view');
        return response()->json([
            'success' => true,
            'data' => $transaction->load(['user', 'student', 'class', 'academicYear']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, FinancialTransaction $transaction)
    {
        Gate::authorize('finance.transactions.update');
        $validated = $request->validate([
            'amount' => 'sometimes|numeric|min:0.01',
            'description' => 'sometimes|string|max:255',
        ]);

        $transaction->update($validated);
        Audit::log($request, 'finance.transaction_updated', 'financial_transaction', $transaction->id, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil diperbarui',
            'data' => $transaction,
        ]);
    }

    public function destroy(FinancialTransaction $transaction)
    {
        Gate::authorize('finance.transactions.delete');
        $transaction->delete();
        Audit::log($request, 'finance.transaction_deleted', 'financial_transaction', $transaction->id, []);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi keuangan berhasil dihapus.',
        ]);
    }

    /**
     * Get summary per bulan/tahun.
     */
    public function summary($year)
    {
        Gate::authorize('finance.summary.view');
        $pemasukan = FinancialTransaction::where('type', 'pemasukan')
            ->where('academic_year_id', $year)
            ->sum('amount');

        $pengeluaran = FinancialTransaction::where('type', 'pengeluaran')
            ->where('academic_year_id', $year)
            ->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'tahun' => $year,
                'total_pemasukan' => $pemasukan,
                'total_pengeluaran' => $pengeluaran,
                'saldo' => $pemasukan - $pengeluaran,
            ],
        ]);
    }
}