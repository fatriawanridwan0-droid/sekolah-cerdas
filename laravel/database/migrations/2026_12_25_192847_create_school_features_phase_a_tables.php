<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('class_student_roles')) {
            Schema::create('class_student_roles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('student_user_id');
                $table->string('role_type', 30); // ketua_kelas, bendahara
                $table->string('status', 20)->default('active'); // active/pending/revoked
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->unique(['class_id', 'student_user_id', 'role_type'], 'class_student_role_unique');
                $table->index(['class_id', 'role_type', 'status']);
            });
        }

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('type', 80)->nullable();
                $table->string('title', 180);
                $table->text('body')->nullable();
                $table->json('data')->nullable();
                $table->string('link', 255)->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'is_read', 'created_at']);
            });
        }

        if (!Schema::hasTable('assignment_exclusions')) {
            Schema::create('assignment_exclusions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assignment_id');
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['assignment_id', 'student_id']);
            });
        }

        if (!Schema::hasTable('cash_fee_plans')) {
            Schema::create('cash_fee_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('created_by');
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->date('due_date')->nullable();
                $table->string('status', 30)->default('draft'); // draft/pending_approval/approved/rejected
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('approval_note')->nullable();
                $table->timestamps();
                $table->index(['class_id', 'status']);
            });
        }

        if (!Schema::hasTable('cash_fee_charges')) {
            Schema::create('cash_fee_charges', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('plan_id');
                $table->unsignedBigInteger('student_id');
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('status', 30)->default('unpaid'); // unpaid/paid
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('confirmed_by')->nullable();
                $table->string('note', 255)->nullable();
                $table->timestamps();
                $table->unique(['plan_id', 'student_id']);
                $table->index(['student_id', 'status']);
            });
        }

        if (Schema::hasTable('attendance_sessions')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('attendance_sessions', 'submitted_by')) {
                    $table->unsignedBigInteger('submitted_by')->nullable()->after('teacher_id');
                }
                if (!Schema::hasColumn('attendance_sessions', 'source_role')) {
                    $table->string('source_role', 30)->default('teacher')->after('submitted_by');
                }
                if (!Schema::hasColumn('attendance_sessions', 'confirmation_status')) {
                    $table->string('confirmation_status', 20)->default('confirmed')->after('source_role'); // pending/confirmed/rejected
                }
                if (!Schema::hasColumn('attendance_sessions', 'confirmed_by')) {
                    $table->unsignedBigInteger('confirmed_by')->nullable()->after('confirmation_status');
                }
                if (!Schema::hasColumn('attendance_sessions', 'confirmed_at')) {
                    $table->timestamp('confirmed_at')->nullable()->after('confirmed_by');
                }
            });
        }

        if (Schema::hasTable('attendance_records')) {
            Schema::table('attendance_records', function (Blueprint $table) {
                if (!Schema::hasColumn('attendance_records', 'approval_status')) {
                    $table->string('approval_status', 20)->default('confirmed')->after('marked_by'); // pending/confirmed/rejected
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('attendance_records')) {
            Schema::table('attendance_records', function (Blueprint $table) {
                if (Schema::hasColumn('attendance_records', 'approval_status')) {
                    $table->dropColumn('approval_status');
                }
            });
        }
        if (Schema::hasTable('attendance_sessions')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $cols = ['submitted_by','source_role','confirmation_status','confirmed_by','confirmed_at'];
                foreach ($cols as $c) {
                    if (Schema::hasColumn('attendance_sessions', $c)) $table->dropColumn($c);
                }
            });
        }
        Schema::dropIfExists('cash_fee_charges');
        Schema::dropIfExists('cash_fee_plans');
        Schema::dropIfExists('assignment_exclusions');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('class_student_roles');
    }
};
