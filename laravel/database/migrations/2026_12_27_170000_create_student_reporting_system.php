<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('school_organizations') && !Schema::hasColumn('school_organizations', 'is_osis')) {
            Schema::table('school_organizations', function (Blueprint $table) {
                $table->boolean('is_osis')->default(false);
            });
        }

        if (Schema::hasTable('school_organization_memberships') && !Schema::hasColumn('school_organization_memberships', 'position_code')) {
            Schema::table('school_organization_memberships', function (Blueprint $table) {
                $table->string('position_code', 24)->default('member');
            });
        }

        if (!Schema::hasTable('school_organization_advisors')) {
            Schema::create('school_organization_advisors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained('school_organizations')->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['organization_id', 'teacher_id'], 'school_org_advisor_unique');
            });
        }

        if (!Schema::hasTable('student_reports')) {
            Schema::create('student_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
                $table->foreignId('organization_id')->nullable()->constrained('school_organizations')->nullOnDelete();
                $table->string('category', 20);
                $table->string('urgency', 20)->default('normal');
                $table->string('title', 160);
                $table->text('description');
                $table->string('route_context', 40)->nullable();
                $table->string('initial_stage', 40);
                $table->string('requested_stage', 40)->nullable();
                $table->string('current_stage', 40);
                $table->string('status', 24)->default('awaiting_response');
                $table->timestamp('response_deadline_at')->nullable();
                $table->timestamp('unanswered_at')->nullable();
                $table->timestamp('first_response_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->unsignedInteger('continue_count')->default(0);
                $table->timestamps();
                $table->index(['reporter_id', 'status'], 'student_report_owner_status_idx');
                $table->index(['class_id', 'status'], 'student_report_class_status_idx');
                $table->index(['status', 'response_deadline_at'], 'student_report_deadline_idx');
            });
        }

        if (!Schema::hasTable('student_report_participants')) {
            Schema::create('student_report_participants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('student_reports')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('stage', 40);
                $table->string('participant_type', 24)->default('handler');
                $table->boolean('is_current')->default(true);
                $table->timestamp('invited_at');
                $table->timestamp('responded_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamps();
                $table->unique(['report_id', 'user_id', 'stage'], 'student_report_participant_unique');
                $table->index(['user_id', 'is_current'], 'student_report_participant_user_idx');
            });
        }

        if (!Schema::hasTable('student_report_messages')) {
            Schema::create('student_report_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('student_reports')->cascadeOnDelete();
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('message_type', 16)->default('message');
                $table->text('body')->nullable();
                $table->timestamps();
                $table->index(['report_id', 'created_at'], 'student_report_message_time_idx');
            });
        }

        if (!Schema::hasTable('student_report_attachments')) {
            Schema::create('student_report_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('student_reports')->cascadeOnDelete();
                $table->foreignId('message_id')->nullable()->constrained('student_report_messages')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('storage_path', 255)->unique('student_report_attachment_path_unique');
                $table->string('media_type', 16);
                $table->string('mime_type', 120);
                $table->string('extension', 12);
                $table->unsignedBigInteger('size_bytes');
                $table->timestamps();
                $table->index(['report_id', 'message_id'], 'student_report_attachment_owner_idx');
            });
        }

        if (!Schema::hasTable('student_report_appeals')) {
            Schema::create('student_report_appeals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('student_reports')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
                $table->string('stage', 40);
                $table->unsignedSmallInteger('appeal_number');
                $table->text('reason');
                $table->timestamp('created_at');
                $table->index(['report_id', 'stage', 'appeal_number'], 'student_report_appeal_count_idx');
            });
        }

        if (!Schema::hasTable('student_report_status_history')) {
            Schema::create('student_report_status_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('student_reports')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 24)->nullable();
                $table->string('to_status', 24);
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at');
                $table->index(['report_id', 'created_at'], 'student_report_status_time_idx');
            });
        }

        if (!Schema::hasTable('student_report_escalations')) {
            Schema::create('student_report_escalations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('student_reports')->cascadeOnDelete();
                $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_stage', 40);
                $table->string('to_stage', 40);
                $table->string('trigger_type', 24);
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at');
                $table->index(['report_id', 'created_at'], 'student_report_escalation_time_idx');
            });
        }

        if (!Schema::hasTable('student_report_settings')) {
            Schema::create('student_report_settings', function (Blueprint $table) {
                $table->string('key', 100)->primary();
                $table->string('value', 255);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        DB::table('student_report_settings')->insertOrIgnore([
            'key' => 'no_response_days',
            'value' => '7',
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        foreach ([
            'student_report_settings',
            'student_report_escalations',
            'student_report_status_history',
            'student_report_appeals',
            'student_report_attachments',
            'student_report_messages',
            'student_report_participants',
            'student_reports',
            'school_organization_advisors',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        if (Schema::hasTable('school_organization_memberships') && Schema::hasColumn('school_organization_memberships', 'position_code')) {
            Schema::table('school_organization_memberships', function (Blueprint $table) {
                $table->dropColumn('position_code');
            });
        }
        if (Schema::hasTable('school_organizations') && Schema::hasColumn('school_organizations', 'is_osis')) {
            Schema::table('school_organizations', function (Blueprint $table) {
                $table->dropColumn('is_osis');
            });
        }
    }
};
