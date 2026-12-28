<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pengaturan perpustakaan (key-value)
        if (! Schema::hasTable('library_settings')) {
        Schema::create('library_settings', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50)->default('library');
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['module', 'key']);
        });
        }

        // 2. Katalog buku fisik & digital
        if (! Schema::hasTable('library_books')) {
        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('author', 200)->nullable();
            $table->string('publisher', 200)->nullable();
            $table->string('isbn', 30)->nullable();
            $table->string('category', 100)->nullable();
            $table->text('description')->nullable();
            $table->enum('book_type', ['fisik', 'digital'])->default('fisik');
            $table->enum('status', ['active', 'retired', 'lost', 'damaged'])->default('active');
            $table->enum('loan_policy', ['returnable', 'on_site_only', 'indefinite'])->default('returnable');
            $table->integer('physical_copy_count')->default(0);
            $table->integer('digital_license_count')->default(0);
            $table->decimal('fine_per_day', 12, 2)->nullable();
            $table->boolean('fine_enabled')->default(true);
            $table->string('cover_path')->nullable();
            $table->string('digital_file_path')->nullable();
            $table->string('digital_file_name')->nullable();
            $table->unsignedBigInteger('digital_file_size')->nullable();
            $table->enum('download_policy', ['allow', 'deny', 'approval'])->default('allow');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['book_type', 'status']);
            $table->index('isbn');
        });
        }

        // 3. Salinan buku fisik
        if (! Schema::hasTable('library_copies')) {
        Schema::create('library_copies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('book_id');
            $table->string('copy_number', 60)->unique();
            $table->enum('condition', ['new', 'good', 'fair', 'poor', 'retired'])->default('good');
            $table->enum('status', ['available', 'loaned', 'maintenance', 'lost', 'damaged'])->default('available');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->foreign('book_id')->references('id')->on('library_books')->cascadeOnDelete();
            $table->index(['book_id', 'status']);
        });
        }

        // 4. Peminjaman (fisik & digital)
        if (! Schema::hasTable('library_loans')) {
        Schema::create('library_loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('book_id')->nullable();
            $table->unsignedBigInteger('copy_id')->nullable();
            $table->unsignedBigInteger('student_user_id');
            $table->enum('loan_type', ['fisik', 'digital'])->default('fisik');
            $table->date('loan_date');
            $table->date('due_date')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->date('return_date')->nullable();
            $table->enum('status', ['active', 'returned', 'overdue', 'lost', 'waived'])->default('active');
            $table->string('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('book_id')->references('id')->on('library_books')->cascadeOnDelete();
            $table->foreign('copy_id')->references('id')->on('library_copies')->cascadeOnDelete();
            $table->foreign('student_user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['student_user_id', 'status']);
            $table->index(['due_date', 'status']);
            $table->index(['book_id', 'status']);
        });
        }

        // 5. Denda keterlambatan (hanya buku fisik returnable)
        if (! Schema::hasTable('library_fines')) {
        Schema::create('library_fines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->date('calculated_at')->nullable();
            $table->enum('status', ['unpaid', 'paid', 'waived'])->default('unpaid');
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->text('payment_note')->nullable();
            $table->timestamps();

            $table->foreign('loan_id')->references('id')->on('library_loans')->cascadeOnDelete();
            $table->index(['loan_id', 'status']);
        });
        }

        // 6. Riwayat status akses anggota perpustakaan
        if (! Schema::hasTable('library_access_history')) {
        Schema::create('library_access_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->enum('action', ['activate', 'deactivate', 'graduate', 'withdraw', 're_enroll', 'transfer']);
            $table->date('action_date');
            $table->string('reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'action_date']);
        });
        }

        // 7. Usulan anggaran perpustakaan
        if (! Schema::hasTable('library_budget_proposals')) {
        Schema::create('library_budget_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->enum('proposal_type', ['buku_baru', 'penggantian', 'nonaktifan', 'sarana']);
            $table->enum('status', ['pending', 'verified', 'approved', 'rejected'])->default('pending');
            $table->unsignedBigInteger('proposed_by');
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'proposed_by']);
        });
        }

        // 8. Realisasi transaksi anggaran
        if (! Schema::hasTable('library_budget_transactions')) {
        Schema::create('library_budget_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('proposal_id')->nullable();
            $table->string('transaction_type', 50);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('description')->nullable();
            $table->enum('status', ['draft', 'verified', 'approved', 'rejected', 'completed'])->default('draft');
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['proposal_id', 'status']);
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('library_budget_transactions');
        Schema::dropIfExists('library_budget_proposals');
        Schema::dropIfExists('library_access_history');
        Schema::dropIfExists('library_fines');
        Schema::dropIfExists('library_loans');
        Schema::dropIfExists('library_copies');
        Schema::dropIfExists('library_books');
        Schema::dropIfExists('library_settings');
    }
};
