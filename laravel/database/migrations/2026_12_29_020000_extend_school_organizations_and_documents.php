<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('school_organizations')) {
            $columnsToAdd = [];
            foreach ([
                'organization_type',
                'organization_field',
                'founded_on',
                'activity_location',
                'responsible_person',
                'responsible_phone',
                'contact_email',
                'estimated_members',
            ] as $column) {
                if (! Schema::hasColumn('school_organizations', $column)) {
                    $columnsToAdd[] = $column;
                }
            }

            if ($columnsToAdd) {
                Schema::table('school_organizations', function (Blueprint $table) use ($columnsToAdd) {
                    if (in_array('organization_type', $columnsToAdd, true)) {
                        $table->string('organization_type', 100)->default('Organisasi sekolah');
                    }
                    if (in_array('organization_field', $columnsToAdd, true)) {
                        $table->string('organization_field', 120)->nullable();
                    }
                    if (in_array('founded_on', $columnsToAdd, true)) {
                        $table->date('founded_on')->nullable();
                    }
                    if (in_array('activity_location', $columnsToAdd, true)) {
                        $table->text('activity_location')->nullable();
                    }
                    if (in_array('responsible_person', $columnsToAdd, true)) {
                        $table->string('responsible_person', 150)->nullable();
                    }
                    if (in_array('responsible_phone', $columnsToAdd, true)) {
                        $table->string('responsible_phone', 30)->nullable();
                    }
                    if (in_array('contact_email', $columnsToAdd, true)) {
                        $table->string('contact_email', 190)->nullable();
                    }
                    if (in_array('estimated_members', $columnsToAdd, true)) {
                        $table->unsignedInteger('estimated_members')->nullable();
                    }
                });
            }
        }

        if (! Schema::hasTable('school_organization_documents')) {
            Schema::create('school_organization_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained('school_organizations')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('original_name', 255);
                $table->string('storage_path', 512);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size_bytes');
                $table->timestamps();
                $table->index(['organization_id', 'created_at'], 'school_org_documents_org_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_organization_documents');

        if (! Schema::hasTable('school_organizations')) {
            return;
        }

        $columnsToDrop = [];
        foreach ([
            'organization_type',
            'organization_field',
            'founded_on',
            'activity_location',
            'responsible_person',
            'responsible_phone',
            'contact_email',
            'estimated_members',
        ] as $column) {
            if (Schema::hasColumn('school_organizations', $column)) {
                $columnsToDrop[] = $column;
            }
        }

        if ($columnsToDrop) {
            Schema::table('school_organizations', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
