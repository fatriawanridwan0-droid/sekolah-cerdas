<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('assignment_job_runs')) {
            Schema::create('assignment_job_runs', function (Blueprint $table) {
                $table->id();
                $table->string('job_type', 60); // similarity|regrade
                $table->unsignedBigInteger('assignment_id')->nullable();
                $table->unsignedBigInteger('submission_id')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('dedupe_key', 120);
                $table->string('status', 20)->default('queued'); // queued|processing|succeeded|failed
                $table->unsignedInteger('attempts')->default(0);
                $table->json('payload')->nullable();
                $table->json('result')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
                $table->unique('dedupe_key');
                $table->index(['job_type', 'status']);
                $table->index(['assignment_id', 'job_type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_job_runs');
    }
};
