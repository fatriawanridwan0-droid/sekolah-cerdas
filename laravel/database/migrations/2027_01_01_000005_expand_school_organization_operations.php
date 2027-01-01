<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_organization_membership_history')) {
            Schema::create('school_organization_membership_history', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('membership_id');
                $table->unsignedBigInteger('organization_id');
                $table->unsignedBigInteger('student_id');
                $table->string('from_status', 20)->nullable();
                $table->string('to_status', 20);
                $table->text('note')->nullable();
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->timestamps();
                $table->index(['organization_id', 'created_at']);
                $table->index(['student_id', 'created_at']);
            });
        }

        if (Schema::hasTable('school_organization_memberships')) {
            Schema::table('school_organization_memberships', function (Blueprint $table) {
                if (! Schema::hasColumn('school_organization_memberships', 'join_reason')) {
                    $table->text('join_reason')->nullable();
                }
                if (! Schema::hasColumn('school_organization_memberships', 'review_note')) {
                    $table->text('review_note')->nullable();
                }
                if (! Schema::hasColumn('school_organization_memberships', 'ended_at')) {
                    $table->timestamp('ended_at')->nullable();
                }
            });
        }

        if (! Schema::hasTable('school_organization_programs')) {
            Schema::create('school_organization_programs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id');
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->unsignedBigInteger('pic_user_id')->nullable();
                $table->unsignedInteger('progress')->default(0);
                $table->string('status', 20)->default('planned');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['organization_id', 'status']);
            });
        }

        if (! Schema::hasTable('school_organization_program_tasks')) {
            Schema::create('school_organization_program_tasks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('program_id');
                $table->string('title', 180);
                $table->unsignedBigInteger('assignee_id')->nullable();
                $table->date('due_date')->nullable();
                $table->string('status', 20)->default('todo');
                $table->text('completion_note')->nullable();
                $table->timestamps();
                $table->index(['program_id', 'status']);
            });
        }

        if (! Schema::hasTable('school_organization_meetings')) {
            Schema::create('school_organization_meetings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id');
                $table->string('title', 180);
                $table->dateTime('starts_at');
                $table->dateTime('ends_at')->nullable();
                $table->string('location', 255)->nullable();
                $table->text('agenda')->nullable();
                $table->text('minutes')->nullable();
                $table->string('status', 20)->default('planned');
                $table->unsignedBigInteger('created_by');
                $table->timestamps();
                $table->index(['organization_id', 'starts_at']);
            });
        }

        if (! Schema::hasTable('school_organization_meeting_attendance')) {
            Schema::create('school_organization_meeting_attendance', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('meeting_id');
                $table->unsignedBigInteger('student_id');
                $table->string('status', 20)->default('pending');
                $table->timestamp('checked_at')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
                $table->unique(['meeting_id', 'student_id']);
            });
        }

        if (! Schema::hasTable('school_organization_meeting_decisions')) {
            Schema::create('school_organization_meeting_decisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('meeting_id');
                $table->text('decision');
                $table->unsignedBigInteger('assignee_id')->nullable();
                $table->date('due_date')->nullable();
                $table->string('status', 20)->default('open');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_organization_finance')) {
            Schema::create('school_organization_finance', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id');
                $table->string('transaction_type', 20);
                $table->string('category', 80);
                $table->string('title', 180);
                $table->decimal('amount', 15, 2);
                $table->date('transaction_date');
                $table->text('description')->nullable();
                $table->string('proof_path', 512)->nullable();
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['organization_id', 'transaction_date']);
                $table->index(['organization_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'school_organization_finance',
            'school_organization_meeting_decisions',
            'school_organization_meeting_attendance',
            'school_organization_meetings',
            'school_organization_program_tasks',
            'school_organization_programs',
            'school_organization_membership_history',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
