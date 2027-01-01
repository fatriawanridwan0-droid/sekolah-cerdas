<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alp_registration_requests')) {
            return;
        }

        Schema::create('alp_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->enum('account_type', ['siswa', 'staff_guru', 'admin', 'orang_tua']);
            $table->string('full_name', 150);
            $table->string('identifier', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->json('payload');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('review_note')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['account_type', 'status']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alp_registration_requests');
    }
};
