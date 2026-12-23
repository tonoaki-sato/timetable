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
        Schema::create('lane_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->nullable()->constrained('festival_editions')->nullOnDelete();
            $table->date('target_date');
            $table->foreignId('source_lane_id')->constrained('lanes')->cascadeOnDelete();
            $table->foreignId('target_lane_id')->constrained('lanes')->cascadeOnDelete();
            $table->foreignId('target_task_group_id')->nullable()->constrained('task_groups')->nullOnDelete()->comment('応援先タスクグループID（任意）');
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('lane_request_id')->nullable()->constrained('lane_requests')->nullOnDelete();
            $table->string('status', 20)->default('dispatched');
            $table->dateTime('dispatched_at');
            $table->dateTime('returned_at')->nullable();
            $table->foreignId('dispatched_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['target_date', 'status'], 'ld_date_status_idx');
            $table->index(['target_date', 'target_lane_id', 'status'], 'ld_date_target_status_idx');
            $table->index(['target_date', 'staff_id', 'status'], 'ld_date_staff_status_idx');
            $table->index(['festival_edition_id', 'target_date', 'status'], 'ld_edition_date_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lane_dispatches');
    }
};
