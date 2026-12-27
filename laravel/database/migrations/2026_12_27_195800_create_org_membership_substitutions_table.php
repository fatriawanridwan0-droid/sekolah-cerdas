<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('org_membership_substitutions')) {
            Schema::create('org_membership_substitutions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('position_id');
                $table->unsignedBigInteger('original_membership_id');
                $table->unsignedBigInteger('substitute_membership_id')->unique('org_substitution_membership_unique');
                $table->timestamp('expires_at');
                $table->string('status', 20)->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['status', 'expires_at'], 'org_substitution_expiry_idx');
                $table->index(['original_membership_id', 'status'], 'org_substitution_original_status_idx');
                $table->index(['class_id', 'position_id', 'status'], 'org_substitution_position_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('org_membership_substitutions');
    }
};
