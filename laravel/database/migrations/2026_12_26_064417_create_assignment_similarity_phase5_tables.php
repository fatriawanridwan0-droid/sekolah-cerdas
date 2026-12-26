<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('assignment_similarity_checks')) {
            Schema::create('assignment_similarity_checks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assignment_id');
                $table->unsignedBigInteger('submission_id');
                $table->unsignedBigInteger('compared_submission_id');
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('compared_student_id');
                $table->decimal('similarity_percent', 5, 2)->default(0);
                $table->boolean('is_flagged')->default(false);
                $table->json('details')->nullable();
                $table->timestamps();
                $table->index(['assignment_id', 'submission_id']);
                $table->index(['assignment_id', 'is_flagged']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_similarity_checks');
    }
};
