<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('org_class_positions') && !Schema::hasColumn('org_class_positions', 'name_override')) {
            Schema::table('org_class_positions', function (Blueprint $table) {
                $table->string('name_override', 100)->nullable()->after('position_id');
            });
        }

        if (!Schema::hasTable('class_teacher_access')) {
            Schema::create('class_teacher_access', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('teacher_id');
                $table->unsignedBigInteger('invited_by')->nullable();
                $table->string('access_type', 20)->default('collaborator');
                $table->string('status', 20)->default('pending');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();
                $table->unique(['class_id', 'teacher_id']);
                $table->index(['teacher_id', 'status']);
            });
        }

        if (Schema::hasTable('classes') && Schema::hasColumn('classes', 'homeroom_teacher_id')) {
            DB::table('classes')
                ->whereNotNull('homeroom_teacher_id')
                ->orderBy('id')
                ->get(['id', 'homeroom_teacher_id'])
                ->each(function ($class) {
                    DB::table('class_teacher_access')->insertOrIgnore([
                        'class_id' => $class->id,
                        'teacher_id' => $class->homeroom_teacher_id,
                        'access_type' => 'homeroom',
                        'status' => 'accepted',
                        'accepted_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                });
        }

        if (!Schema::hasTable('school_organizations')) {
            Schema::create('school_organizations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->string('name', 120)->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index('is_active');
            });
        }

        if (!Schema::hasTable('school_organization_memberships')) {
            Schema::create('school_organization_memberships', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id');
                $table->unsignedBigInteger('student_id');
                $table->string('status', 20)->default('pending');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->unique(['organization_id', 'student_id'], 'school_org_membership_unique');
                $table->index(['status', 'organization_id'], 'school_org_membership_status_idx');
                $table->index(['student_id', 'status'], 'school_org_membership_student_idx');
            });
        }
        if (!Schema::hasIndex('school_organization_memberships', 'school_org_membership_unique')) {
            Schema::table('school_organization_memberships', function (Blueprint $table) {
                $table->unique(['organization_id', 'student_id'], 'school_org_membership_unique');
            });
        }
        if (!Schema::hasIndex('school_organization_memberships', 'school_org_membership_status_idx')) {
            Schema::table('school_organization_memberships', function (Blueprint $table) {
                $table->index(['status', 'organization_id'], 'school_org_membership_status_idx');
            });
        }
        if (!Schema::hasIndex('school_organization_memberships', 'school_org_membership_student_idx')) {
            Schema::table('school_organization_memberships', function (Blueprint $table) {
                $table->index(['student_id', 'status'], 'school_org_membership_student_idx');
            });
        }

        if (!Schema::hasTable('class_duty_schedules')) {
            Schema::create('class_duty_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('class_id');
                $table->string('status', 20)->default('pending');
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->index(['class_id', 'status']);
            });
        }

        if (!Schema::hasTable('class_duty_assignments')) {
            Schema::create('class_duty_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('schedule_id');
                $table->unsignedTinyInteger('day_of_week');
                $table->unsignedBigInteger('student_id');
                $table->timestamps();
                $table->unique(['schedule_id', 'day_of_week', 'student_id'], 'class_duty_assignment_unique');
                $table->index(['day_of_week', 'student_id'], 'class_duty_assignment_student_day_idx');
            });
        }
        if (!Schema::hasIndex('class_duty_assignments', 'class_duty_assignment_unique')) {
            Schema::table('class_duty_assignments', function (Blueprint $table) {
                $table->unique(['schedule_id', 'day_of_week', 'student_id'], 'class_duty_assignment_unique');
            });
        }
        if (!Schema::hasIndex('class_duty_assignments', 'class_duty_assignment_student_day_idx')) {
            Schema::table('class_duty_assignments', function (Blueprint $table) {
                $table->index(['day_of_week', 'student_id'], 'class_duty_assignment_student_day_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_duty_assignments');
        Schema::dropIfExists('class_duty_schedules');
        Schema::dropIfExists('school_organization_memberships');
        Schema::dropIfExists('school_organizations');
        Schema::dropIfExists('class_teacher_access');

        if (Schema::hasTable('org_class_positions') && Schema::hasColumn('org_class_positions', 'name_override')) {
            Schema::table('org_class_positions', function (Blueprint $table) {
                $table->dropColumn('name_override');
            });
        }
    }
};
