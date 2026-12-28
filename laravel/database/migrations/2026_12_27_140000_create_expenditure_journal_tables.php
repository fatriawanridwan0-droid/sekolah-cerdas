<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateExpenditureJournalTables extends Migration
{
    public function up(): void
    {
        // Table: cash_expenditures - pemasukan kas keluar (pengeluaran)
        if (! Schema::hasTable('cash_expenditures')) {
        Schema::create('cash_expenditures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_fee_plan_id')->nullable()->constrained('cash_fee_plans')->onDelete('set null');
            $table->foreignId('student_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('teacher_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2);
            $table->date('expenditure_date')->nullable();
            $table->enum('status', ['draft', 'approved', 'rejected', 'paid'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['status', 'expenditure_date']);
            $table->index('cash_fee_plan_id');
        });
        }

        // Table: cash_journal - jurnal catatan pengeluaran/terima kas
        if (! Schema::hasTable('cash_journal')) {
        Schema::create('cash_journal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_expenditure_id')->nullable()->constrained('cash_expenditures')->onDelete('cascade');
            $table->string('journal_type', 50); // 'expense', 'income', 'transfer', 'adjustment'
            $table->string('reference_type', 100); // 'CashExpenditure', 'CashFeePlan', etc.
            $table->foreignId('reference_id')->nullable();
            $table->string('narration', 255); // Keterangan jurnal
            $table->decimal('journal_amount', 15, 2);
            $table->date('journal_date')->default(DB::raw('(CURRENT_DATE)'));
            $table->enum('status', ['draft', 'posted', 'reconciled'])->default('draft');
            $table->foreignId('posted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['journal_type', 'journal_date']);
            $table->index('cash_expenditure_id');
        });
        }

        // Table: cash_payment_methods - metode pembayaran untuk jurnal
        if (! Schema::hasTable('cash_payment_methods')) {
        Schema::create('cash_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50); // 'Cash', 'Transfer', 'Check', 'Credit Card'
            $table->string('code', 20)->unique;
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        }

        // Insert default payment methods
        DB::statement("INSERT INTO cash_payment_methods (name, code) VALUES ('Tunai', 'CASH'), ('Transfer Bank', 'TRANSFER'), ('Cek', 'CHECK'), ('Kartu Kredit', 'CREDIT') ON DUPLICATE KEY UPDATE name=VALUES(name), code=VALUES(code)");
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_payment_methods');
        Schema::dropIfExists('cash_journal');
        Schema::dropIfExists('cash_expenditures');
    }
}