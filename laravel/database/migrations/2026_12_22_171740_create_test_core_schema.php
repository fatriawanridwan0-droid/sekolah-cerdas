<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing') === false) {
            return;
        }

        if (! Schema::hasTable('academic_years')) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->id();
                $table->string('name', 30)->unique();
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('levels')) {
            Schema::create('levels', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 60);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('identifier', 40)->unique();
                $table->string('full_name', 150);
                $table->string('email', 190)->nullable()->unique();
                $table->string('password_hash', 255);
                $table->string('role', 30)->default('student');
                $table->unsignedBigInteger('class_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('must_change_password')->default(false);
                $table->timestamp('last_login_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('classes')) {
            Schema::create('classes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('level_id');
                $table->unsignedBigInteger('academic_year_id');
                $table->unsignedTinyInteger('grade_number')->nullable();
                $table->string('section', 12)->default('A');
                $table->string('name', 50);
                $table->unsignedBigInteger('homeroom_teacher_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('subjects')) {
            Schema::create('subjects', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 100);
                $table->unsignedBigInteger('level_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('assignments')) {
            Schema::create('assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('subject_id');
                $table->unsignedBigInteger('teacher_id');
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->dateTime('due_at');
                $table->decimal('max_score', 6, 2)->default(100);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('assignment_submissions')) {
            Schema::create('assignment_submissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assignment_id');
                $table->unsignedBigInteger('student_id');
                $table->text('answer_text')->nullable();
                $table->string('stored_file_name', 255)->nullable();
                $table->string('original_file_name', 255)->nullable();
                $table->dateTime('submitted_at')->nullable();
                $table->decimal('score', 6, 2)->nullable();
                $table->text('feedback')->nullable();
                $table->unsignedBigInteger('graded_by')->nullable();
                $table->dateTime('graded_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Test-only baseline migration: never drop tables outside testing.
    }
};
