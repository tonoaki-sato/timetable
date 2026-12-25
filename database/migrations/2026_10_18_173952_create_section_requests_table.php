<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('section_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->date('target_date');
            $table->foreignId('requested_by_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('request_type', 30)->comment('staffing:人員応援要請, equipment:必要機材申請');
            $table->unsignedSmallInteger('requested_count')->default(1)->comment('要請人数または必要機材数量');
            $table->string('equipment_name')->nullable()->comment('必要機材名');
            $table->text('reason')->nullable()->comment('理由・備考・受け渡し場所');
            $table->string('status', 30)->default('pending')->index()->comment('pending / approved / resolved / rejected');
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['target_date', 'section_id', 'status']);
            $table->index(['festival_edition_id', 'target_date', 'status'], 'sr_edition_date_status_idx');
            $table->index(['status', 'id']);
            $table->index(['section_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('section_requests');
    }
};
