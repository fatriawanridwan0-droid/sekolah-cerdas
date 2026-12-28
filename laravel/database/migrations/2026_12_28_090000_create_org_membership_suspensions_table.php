<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('org_membership_suspensions')) {
            Schema::create('org_membership_suspensions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->default(1);
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('position_id');
                $table->unsignedBigInteger('membership_id');
                $table->timestamp('expires_at');
                $table->string('status', 20)->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['status', 'expires_at'], 'org_suspension_expiry_idx');
                $table->index(['membership_id', 'status'], 'org_suspension_membership_status_idx');
                $table->index(['class_id', 'position_id', 'status'], 'org_suspension_position_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('org_membership_suspensions');
    }
};
