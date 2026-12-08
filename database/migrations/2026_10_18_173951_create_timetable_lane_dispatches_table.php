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
        Schema::create('timetable_lane_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->foreignId('source_timetable_lane_id')->constrained('timetable_lanes')->cascadeOnDelete();
            $table->foreignId('target_timetable_lane_id')->constrained('timetable_lanes')->cascadeOnDelete();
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

            $table->index(['timetable_id', 'status']);
            $table->index(['timetable_id', 'target_timetable_lane_id', 'status'], 'tld_tt_target_status_idx');
            $table->index(['timetable_id', 'staff_id', 'status'], 'tld_tt_staff_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetable_lane_dispatches');
    }
};
