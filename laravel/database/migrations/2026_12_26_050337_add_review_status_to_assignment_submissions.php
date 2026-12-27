<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assignment_submissions')) {
            Schema::table('assignment_submissions', function (Blueprint $table) {
                if (!Schema::hasColumn('assignment_submissions', 'status')) {
                    $table->string('status', 20)->default('submitted')->after('original_file_name'); // submitted|accepted|revision|rejected
                }
                if (!Schema::hasColumn('assignment_submissions', 'review_reason')) {
                    $table->text('review_reason')->nullable()->after('feedback');
                }
                if (!Schema::hasColumn('assignment_submissions', 'reviewed_at')) {
                    $table->dateTime('reviewed_at')->nullable()->after('graded_at');
                }
            });
        }

        if (Schema::hasTable('assignment_submission_versions')) {
            Schema::table('assignment_submission_versions', function (Blueprint $table) {
                if (!Schema::hasColumn('assignment_submission_versions', 'status')) {
                    $table->string('status', 20)->default('submitted')->after('original_file_name');
                }
                if (!Schema::hasColumn('assignment_submission_versions', 'review_reason')) {
                    $table->text('review_reason')->nullable()->after('feedback');
                }
                if (!Schema::hasColumn('assignment_submission_versions', 'reviewed_at')) {
                    $table->dateTime('reviewed_at')->nullable()->after('graded_at');
                }
                if (!Schema::hasColumn('assignment_submission_versions', 'graded_by')) {
                    $table->unsignedBigInteger('graded_by')->nullable()->after('graded_at');
                }
            });
        }

        if (Schema::hasTable('assignments')) {
            Schema::table('assignments', function (Blueprint $table) {
                if (!Schema::hasColumn('assignments', 'allow_resubmit')) {
                    $table->boolean('allow_resubmit')->default(true)->after('is_published');
                }
            });
        }

        if (Schema::hasTable('assignment_submissions')) {
            // Backfill: existing graded submissions considered accepted.
            DB::table('assignment_submissions')
                ->whereNull('status')
                ->orWhere('status', 'submitted')
                ->whereNotNull('graded_at')
                ->update(['status' => 'accepted', 'reviewed_at' => DB::raw('COALESCE(reviewed_at, graded_at)')]);

            DB::table('assignment_submissions')
                ->whereNull('status')
                ->update(['status' => 'submitted']);
        }

    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (Schema::hasColumn('assignments', 'allow_resubmit')) {
                $table->dropColumn('allow_resubmit');
            }
        });
        Schema::table('assignment_submission_versions', function (Blueprint $table) {
            foreach (['graded_by', 'reviewed_at', 'review_reason', 'status'] as $col) {
                if (Schema::hasColumn('assignment_submission_versions', $col)) $table->dropColumn($col);
            }
        });
        Schema::table('assignment_submissions', function (Blueprint $table) {
            foreach (['reviewed_at', 'review_reason', 'status'] as $col) {
                if (Schema::hasColumn('assignment_submissions', $col)) $table->dropColumn($col);
            }
        });
    }
};
