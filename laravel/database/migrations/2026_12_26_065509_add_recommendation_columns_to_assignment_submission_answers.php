<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('assignment_submission_answers', 'recommended_score')) {
            Schema::table('assignment_submission_answers', function (Blueprint $table) {
                $table->decimal('recommended_score', 8, 2)->nullable();
                $table->text('recommendation_note')->nullable();
                $table->string('graded_source', 30)->nullable(); // auto_mcq|essay_recommended|manual
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('assignment_submission_answers', 'recommended_score')) {
            Schema::table('assignment_submission_answers', function (Blueprint $table) {
                $table->dropColumn(['recommended_score', 'recommendation_note', 'graded_source']);
            });
        }
    }
};
