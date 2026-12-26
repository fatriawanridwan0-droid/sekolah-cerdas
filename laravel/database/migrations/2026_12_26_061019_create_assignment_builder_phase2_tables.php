<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'assignment_type')) {
                $table->string('assignment_type', 20)->default('legacy'); // legacy|mcq|essay|mixed
            }
            if (!Schema::hasColumn('assignments', 'kind')) {
                $table->string('kind', 20)->default('tugas'); // harian|pr|tugas
            }
            if (!Schema::hasColumn('assignments', 'starts_at')) {
                $table->dateTime('starts_at')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'publish_at')) {
                $table->dateTime('publish_at')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'published_at')) {
                $table->dateTime('published_at')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'status')) {
                $table->string('status', 20)->default('published'); // draft|scheduled|published
            }
            if (!Schema::hasColumn('assignments', 'shuffle_questions')) {
                $table->boolean('shuffle_questions')->default(false);
            }
            if (!Schema::hasColumn('assignments', 'shuffle_options')) {
                $table->boolean('shuffle_options')->default(false);
            }
        });

        if (!Schema::hasTable('assignment_recipients')) {
            Schema::create('assignment_recipients', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assignment_id');
                $table->unsignedBigInteger('class_id')->nullable();
                $table->unsignedBigInteger('student_id')->nullable();
                $table->timestamps();
                $table->unique(['assignment_id', 'class_id', 'student_id'], 'assignment_recipients_unique');
                $table->index(['assignment_id']);
                $table->index(['class_id']);
                $table->index(['student_id']);
            });
        }

        if (!Schema::hasTable('assignment_questions')) {
            Schema::create('assignment_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assignment_id');
                $table->string('type', 10); // mcq|essay
                $table->text('prompt');
                $table->text('rubric')->nullable(); // pedoman penilaian / kunci esai
                $table->decimal('points', 8, 2)->default(1);
                $table->unsignedInteger('order_no')->default(1);
                $table->string('image_path')->nullable();
                $table->timestamps();
                $table->index(['assignment_id', 'order_no']);
            });
        }

        if (!Schema::hasTable('assignment_question_options')) {
            Schema::create('assignment_question_options', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('question_id');
                $table->string('option_key', 10); // A,B,C...
                $table->text('option_text')->nullable();
                $table->boolean('is_correct')->default(false);
                $table->unsignedInteger('order_no')->default(1);
                $table->timestamps();
                $table->index(['question_id', 'order_no']);
            });
        }

        if (!Schema::hasTable('assignment_submission_answers')) {
            Schema::create('assignment_submission_answers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('submission_id');
                $table->unsignedBigInteger('question_id');
                $table->unsignedBigInteger('option_id')->nullable();
                $table->text('answer_text')->nullable();
                $table->decimal('score', 8, 2)->nullable();
                $table->boolean('is_correct')->nullable();
                $table->text('teacher_note')->nullable();
                $table->timestamps();
                $table->unique(['submission_id', 'question_id']);
                $table->index(['question_id']);
            });
        }

        // Backfill: existing assignments become class recipients.
        $assignments = DB::table('assignments')->select('id', 'class_id', 'is_published', 'publish_at', 'published_at', 'status')->get();
        foreach ($assignments as $a) {
            $exists = DB::table('assignment_recipients')->where('assignment_id', $a->id)->where('class_id', $a->class_id)->whereNull('student_id')->exists();
            if (!$exists) {
                DB::table('assignment_recipients')->insert([
                    'assignment_id' => $a->id,
                    'class_id' => $a->class_id,
                    'student_id' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $status = ($a->is_published ?? 1) ? 'published' : 'draft';
            DB::table('assignments')->where('id', $a->id)->update([
                'status' => $a->status ?: $status,
                'assignment_type' => DB::raw("COALESCE(NULLIF(assignment_type,''),'legacy')"),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_submission_answers');
        Schema::dropIfExists('assignment_question_options');
        Schema::dropIfExists('assignment_questions');
        Schema::dropIfExists('assignment_recipients');
        Schema::table('assignments', function (Blueprint $table) {
            foreach (['shuffle_options','shuffle_questions','status','published_at','publish_at','starts_at','kind','assignment_type'] as $col) {
                if (Schema::hasColumn('assignments', $col)) $table->dropColumn($col);
            }
        });
    }
};
